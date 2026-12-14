<?php

namespace Tests\Feature;

use App\Commands\SendPromotionConfirmationEmailCommand;
use App\Events\ListingPromoted;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Listing;
use App\Models\PromotionPlan;
use App\Models\StatEvent;
use App\Models\User;
use App\Services\RabbitMqPublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use Worker\PromotionEmailProcessor;

require_once dirname(__DIR__, 2) . '/worker/PromotionEmailProcessor.php';

class RabbitMqEmailCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_serializes_and_deserializes_cleanly(): void
    {
        $original = new SendPromotionConfirmationEmailCommand(
            commandId: 'cmd-1234',
            listingId: 42,
            listingTitle: 'Servicii Instalator Suceava',
            userId: 7,
            recipientEmail: 'andrei@example.com',
            recipientName: 'Andrei Popescu',
            planName: 'Pro 7 Days',
            dispatchedAt: '2026-12-14T18:00:00+02:00',
        );

        $json = $original->toJson();
        $restored = SendPromotionConfirmationEmailCommand::fromJson($json);

        $this->assertSame('cmd-1234', $restored->commandId);
        $this->assertSame(42, $restored->listingId);
        $this->assertSame('Servicii Instalator Suceava', $restored->listingTitle);
        $this->assertSame(7, $restored->userId);
        $this->assertSame('andrei@example.com', $restored->recipientEmail);
        $this->assertSame('Andrei Popescu', $restored->recipientName);
        $this->assertSame('Pro 7 Days', $restored->planName);
    }

    public function test_rabbitmq_url_and_discrete_config_resolution(): void
    {
        $cloudParams = RabbitMqPublisherService::resolveConnectionParams([
            'url' => 'amqps://demoUser:s3cr3t@cow.rmq2.cloudamqp.com/demoVhost',
        ]);

        $this->assertTrue($cloudParams['ssl']);
        $this->assertSame('cow.rmq2.cloudamqp.com', $cloudParams['host']);
        $this->assertSame(5671, $cloudParams['port']);
        $this->assertSame('demoUser', $cloudParams['user']);
        $this->assertSame('s3cr3t', $cloudParams['password']);
        $this->assertSame('demoVhost', $cloudParams['vhost']);

        $localParams = RabbitMqPublisherService::resolveConnectionParams([
            'host' => '127.0.0.1',
            'port' => 5672,
            'user' => 'guest',
            'password' => 'guest',
            'vhost' => '/',
        ]);

        $this->assertFalse($localParams['ssl']);
        $this->assertSame('127.0.0.1', $localParams['host']);
        $this->assertSame(5672, $localParams['port']);
        $this->assertSame('/', $localParams['vhost']);
    }

    public function test_listing_promoted_dispatches_email_command_to_rabbitmq_and_worker_processes_it(): void
    {
        $user = User::factory()->create([
            'name' => 'Maria Ionescu',
            'email' => 'maria@example.com',
        ]);
        $category = Category::create(['name' => 'Design', 'description' => 'Grafica']);
        $plan = PromotionPlan::create([
            'name' => 'Pro 7 Days',
            'price' => 29.00,
            'currency' => 'RON',
            'durationDays' => 7,
            'maxItems' => 5,
        ]);
        $listing = Listing::create([
            'provider_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Design Logo Profesional',
            'description' => 'Descriere serviciu',
            'price' => 250,
            'priceType' => 'fix',
            'city' => 'Suceava',
            'status' => 'activ',
            'is_featured' => true,
        ]);

        $capturedCommand = null;
        $publisherMock = Mockery::mock(RabbitMqPublisherService::class);
        $publisherMock
            ->shouldReceive('publishPromotionConfirmationEmail')
            ->once()
            ->withArgs(function (SendPromotionConfirmationEmailCommand $command) use (&$capturedCommand, $listing, $user, $plan) {
                $capturedCommand = $command;

                return $command->listingId === $listing->id
                    && $command->recipientEmail === $user->email
                    && $command->planName === $plan->name;
            })
            ->andReturn(true);

        $this->app->instance(RabbitMqPublisherService::class, $publisherMock);

        ListingPromoted::dispatch($listing, $user->id, $plan);

        $this->assertInstanceOf(SendPromotionConfirmationEmailCommand::class, $capturedCommand);

        // Simulate the separate Worker process consuming the JSON command from RabbitMQ
        $tempLog = storage_path('logs/test-worker-emails.log');
        if (file_exists($tempLog)) {
            unlink($tempLog);
        }

        try {
            $processor = new PromotionEmailProcessor(
                mailer: 'log',
                fromAddress: 'noreply@omulpotrivit.local',
                fromName: 'Omul Potrivit',
                logFilePath: $tempLog,
            );

            $result = $processor->process($capturedCommand->toJson());

            $this->assertSame($capturedCommand->commandId, $result['command_id']);
            $this->assertSame('maria@example.com', $result['to']);
            $this->assertSame('log', $result['transport']);
            $this->assertFileExists($tempLog);

            $logContent = file_get_contents($tempLog);
            $this->assertStringContainsString('Design Logo Profesional', (string) $logContent);
            $this->assertStringContainsString('Pro 7 Days', (string) $logContent);
            $this->assertStringContainsString('maria@example.com', (string) $logContent);
        } finally {
            if (file_exists($tempLog)) {
                unlink($tempLog);
            }
        }
    }

    public function test_rabbitmq_publish_failure_is_logged_and_does_not_block_other_listeners(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $category = Category::create(['name' => 'Auto', 'description' => 'Transport']);
        $listing = Listing::create([
            'provider_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Transport Marfa',
            'description' => 'Desc',
            'price' => 150,
            'priceType' => 'fix',
            'city' => 'Iasi',
            'status' => 'activ',
            'is_featured' => true,
        ]);

        $failingPublisher = Mockery::mock(RabbitMqPublisherService::class);
        $failingPublisher
            ->shouldReceive('publishPromotionConfirmationEmail')
            ->once()
            ->andThrow(new RuntimeException('Broker connection refused'));
        $this->app->instance(RabbitMqPublisherService::class, $failingPublisher);

        ListingPromoted::dispatch($listing, $user->id, null);

        $this->assertSame(1, AppNotification::where('user_id', $user->id)->where('kind', 'listing_promoted')->count());
        $this->assertSame(1, StatEvent::where('listing_id', $listing->id)->where('eventType', 'promovare')->count());

        Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context) use ($listing) {
            return $message === 'QueuePromotionConfirmationEmail listener failed'
                && ($context['listing_id'] ?? null) === $listing->id
                && ($context['error'] ?? null) === 'Broker connection refused';
        })->once();
    }

    public function test_worker_processor_rejects_malformed_command_payload(): void
    {
        $processor = new PromotionEmailProcessor(mailer: 'log');

        $this->expectException(InvalidArgumentException::class);
        $processor->process(json_encode(['command' => 'UnknownCommand', 'payload' => []]));
    }
}

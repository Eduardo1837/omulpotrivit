<?php

namespace Worker;

use App\Commands\SendPromotionConfirmationEmailCommand;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Standalone command processor for the separate RabbitMQ Email Worker application.
 * Does not require booting the Laravel HTTP framework.
 */
final class PromotionEmailProcessor
{
    public function __construct(
        private readonly string $mailer = 'log',
        private readonly string $fromAddress = 'noreply@omulpotrivit.local',
        private readonly string $fromName = 'Omul Potrivit',
        private readonly string $logFilePath = '',
        private readonly ?string $smtpDsn = null,
    ) {}

    /**
     * Processes a raw JSON command message from RabbitMQ and delivers the confirmation email.
     *
     * @return array{command_id: string, to: string, subject: string, transport: string}
     */
    public function process(string $rawJson): array
    {
        $command = SendPromotionConfirmationEmailCommand::fromJson($rawJson);

        $subject = "Confirmare promovare anunț: {$command->listingTitle}";
        $planLine = $command->planName !== null
            ? "Plan activat: {$command->planName}\n"
            : "Tip promovare: Promovare activată din cont\n";

        $body = "Salut, {$command->recipientName}!\n\n"
            . "Anunțul tău \"{$command->listingTitle}\" (ID #{$command->listingId}) a fost promovat cu succes pe Omul Potrivit.\n"
            . $planLine
            . "Data înregistrării comenzii: {$command->dispatchedAt}\n\n"
            . "Îți mulțumim că folosești Omul Potrivit!\n";

        if ($this->mailer === 'smtp' && $this->smtpDsn !== null && $this->smtpDsn !== '') {
            $email = (new Email())
                ->from(new Address($this->fromAddress, $this->fromName))
                ->to(new Address($command->recipientEmail, $command->recipientName))
                ->subject($subject)
                ->text($body);

            $mailer = new Mailer(Transport::fromDsn($this->smtpDsn));
            $mailer->send($email);

            return [
                'command_id' => $command->commandId,
                'to' => $command->recipientEmail,
                'subject' => $subject,
                'transport' => 'smtp',
            ];
        }

        $this->writeToLog($command, $subject, $body);

        return [
            'command_id' => $command->commandId,
            'to' => $command->recipientEmail,
            'subject' => $subject,
            'transport' => 'log',
        ];
    }

    private function writeToLog(
        SendPromotionConfirmationEmailCommand $command,
        string $subject,
        string $body
    ): void {
        $targetPath = $this->logFilePath !== ''
            ? $this->logFilePath
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'worker-emails.log';

        $directory = dirname($targetPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $entry = sprintf(
            "[%s] COMMAND=%s ID=%s TO=%s SUBJECT=\"%s\"\n%s%s\n",
            date('Y-m-d H:i:s'),
            SendPromotionConfirmationEmailCommand::COMMAND_NAME,
            $command->commandId,
            $command->recipientEmail,
            $subject,
            $body,
            str_repeat('-', 60)
        );

        file_put_contents($targetPath, $entry, FILE_APPEND | LOCK_EX);
    }
}

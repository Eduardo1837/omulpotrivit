<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $listings = Listing::all()->keyBy('title');

        // Realistic Romanian reviews across active listings
        // Respects unique (listing_id, author_id) and ensures author != provider
        // Includes 2 hidden reviews (is_hidden = true) for admin moderation testing
        $reviews = [
            [
                'listing' => 'Servicii de curățenie generală',
                'author' => 'razvan.tudor@example.com',
                'rating' => 5,
                'comment' => 'Apartamentul a strălucit de curățenie! Maria a fost punctuală, atentă la detalii și foarte organizată.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Servicii de curățenie generală',
                'author' => 'sorina.petrescu@example.com',
                'rating' => 5,
                'comment' => 'Recomand cu mare drag, preț corect și rezultate excelente chiar și în bucătărie și baie.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Dezvoltare aplicații web (Laravel & Next.js)',
                'author' => 'alex.marinescu@example.com',
                'rating' => 5,
                'comment' => 'Cod foarte curat, comunicare excelentă și livrare înainte de termen. Vom mai colabora sigur.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Meditații Programare Java și JADE',
                'author' => 'andrei@example.com',
                'rating' => 5,
                'comment' => 'Explicații super clare pe proiectul de facultate cu agenți JADE, am reușit să înțeleg tot în 2 ședințe.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Scripturi C# și mecanici Unity 3D',
                'author' => 'eduard@master.usv',
                'rating' => 5,
                'comment' => 'Controller-ul third-person și sistemul de input au funcționat impecabil din prima.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Scripturi C# și mecanici Unity 3D',
                'author' => 'vlad.moldovan@example.com',
                'rating' => 4,
                'comment' => 'Foarte priceput pe Unity și C#, mi-a rezolvat bug-urile de animație rapid.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Identitate vizuală completă (Logo + Brand Book)',
                'author' => 'sorina.petrescu@example.com',
                'rating' => 5,
                'comment' => 'Elena ne-a surprins cu 3 concepte superbe. Brand book-ul arată ca de agenție internațională.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Identitate vizuală completă (Logo + Brand Book)',
                'author' => 'diana.munteanu@example.com',
                'rating' => 5,
                'comment' => 'Logo-ul pentru laboratorul meu de cofetărie a ieșit exact cum visam. Mulțumesc!',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Magazin online la cheie (WooCommerce / Shopify)',
                'author' => 'elena.dumitrescu@example.com',
                'rating' => 5,
                'comment' => 'Integrarea cu curierii și plățile online a mers fără nicio problemă, site-ul se încarcă instant.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Meditații Matematică pentru Bacalaureat și Evaluare Națională',
                'author' => 'raluca.diaconu@example.com',
                'rating' => 5,
                'comment' => 'Fratele meu a crescut de la 6.50 la 9.40 în simulare după doar 3 luni cu Ioana.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Electrician autorizat ANRE — intervenții și tablouri electrice',
                'author' => 'bogdan.enache@example.com',
                'rating' => 5,
                'comment' => 'Lucrare impecabilă la tabloul electric, totul etichetat frumos și testat cu aparatul.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Electrician autorizat ANRE — intervenții și tablouri electrice',
                'author' => 'catalin.nistor@example.com',
                'rating' => 4,
                'comment' => 'Profesionist și serios, a ajuns la ora stabilită și a lăsat curat în urmă.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Antrenor personal fitness & slăbire sănătoasă (sală sau online)',
                'author' => 'ioana.radu@example.com',
                'rating' => 5,
                'comment' => 'Antrenamentele sunt variate și planul alimentar e super ușor de urmat. Recomand!',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Transport mobilă și mutări apartamente cu dubă 3.5t',
                'author' => 'maria@example.com',
                'rating' => 5,
                'comment' => 'Ne-au mutat tot apartamentul din Suceava fără nicio zgârietură pe mobilă. Foarte rapizi!',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Editare video YouTube, TikTok & Instagram Reels',
                'author' => 'cristina.stanciu@example.com',
                'rating' => 5,
                'comment' => 'Reels-urile editate de Raluca au dublat rata de retenție pe contul meu de fitness.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Curățare praf laptop/PC, înlocuire pastă termică și upgrade SSD',
                'author' => 'mihai.gheorghe@example.com',
                'rating' => 5,
                'comment' => 'Temperaturile pe laptop au scăzut cu aproape 18 grade după curățare și pastă nouă.',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Torturi artizanale și candy bar cu ingrediente naturale',
                'author' => 'razvan.tudor@example.com',
                'rating' => 5,
                'comment' => 'Cel mai bun tort cu mascarpone și fructe de pădure, toți invitații au cerut rețeta!',
                'is_hidden' => false,
            ],
            [
                'listing' => 'Preparare deserturi: Iaurt Stracciatella de casă',
                'author' => 'andrei@example.com',
                'rating' => 4,
                'comment' => 'Foarte gustos și natural, livrare rapidă în Botoșani.',
                'is_hidden' => false,
            ],
            // --- 2 hidden reviews (is_hidden = true) for Admin Moderation testing ---
            [
                'listing' => 'Magazin online la cheie (WooCommerce / Shopify)',
                'author' => 'razvan.tudor@example.com',
                'rating' => 1,
                'comment' => 'Spam promoțional — vizitați site-ul meu pentru oferte false.',
                'is_hidden' => true,
            ],
            [
                'listing' => 'Transport mobilă și mutări apartamente cu dubă 3.5t',
                'author' => 'sorina.petrescu@example.com',
                'rating' => 2,
                'comment' => 'Recenzie ascunsă de moderator pentru limbaj nepotrivit.',
                'is_hidden' => true,
            ],
        ];

        foreach ($reviews as $reviewData) {
            $listing = $listings->get($reviewData['listing']);
            $author = $users->get($reviewData['author']);

            if (! $listing || ! $author || $listing->provider_id === $author->id) {
                continue;
            }

            Review::updateOrCreate(
                [
                    'listing_id' => $listing->id,
                    'author_id' => $author->id,
                ],
                [
                    'rating' => $reviewData['rating'],
                    'comment' => $reviewData['comment'],
                    'is_hidden' => $reviewData['is_hidden'],
                ]
            );
        }
    }
}

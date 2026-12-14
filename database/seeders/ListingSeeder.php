<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Promotion;
use App\Models\PromotionPlan;
use App\Models\StatEvent;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class ListingSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $categories = Category::all()->keyBy('name');

        // --- 1. Promotion Plans ---
        $plansData = [
            [
                'name' => 'Free',
                'description' => 'Ideal pentru a începe: 1 anunț gratuit activ, fără promovare plătită.',
                'price' => 0.00,
                'currency' => 'RON',
                'durationDays' => 0,
                'maxItems' => 1,
                'is_hidden' => false,
                'is_deleted' => false,
            ],
            [
                'name' => 'Pro 7 Days',
                'description' => 'Vizibilitate sporită timp de 7 zile pentru până la 5 anunțuri promovate.',
                'price' => 29.00,
                'currency' => 'RON',
                'durationDays' => 7,
                'maxItems' => 5,
                'is_hidden' => false,
                'is_deleted' => false,
            ],
            [
                'name' => 'Business 30 Days',
                'description' => 'Pachet complet pentru profesioniști: promovare 30 de zile și anunțuri promovate nelimitate.',
                'price' => 79.00,
                'currency' => 'RON',
                'durationDays' => 30,
                'maxItems' => null,
                'is_hidden' => false,
                'is_deleted' => false,
            ],
        ];

        foreach ($plansData as $plan) {
            PromotionPlan::updateOrCreate(['name' => $plan['name']], $plan);
        }

        $proPlan = PromotionPlan::where('name', 'Pro 7 Days')->first();
        $businessPlan = PromotionPlan::where('name', 'Business 30 Days')->first();

        // --- 2. Tags ---
        $tags = [
            ['name' => 'Programare', 'slug' => 'programare'],
            ['name' => 'Gaming', 'slug' => 'gaming'],
            ['name' => 'Remote', 'slug' => 'remote'],
            ['name' => 'La Domiciliu', 'slug' => 'la-domiciliu'],
            ['name' => 'Meditații', 'slug' => 'meditatii'],
            ['name' => 'Design', 'slug' => 'design'],
            ['name' => 'Foto-Video', 'slug' => 'foto-video'],
            ['name' => 'Reparații', 'slug' => 'reparatii'],
            ['name' => 'Transport', 'slug' => 'transport'],
            ['name' => 'Fitness', 'slug' => 'fitness'],
        ];

        foreach ($tags as $tag) {
            Tag::updateOrCreate(['slug' => $tag['slug']], $tag);
        }

        // --- 3. Listings (40 realistic Romanian listings) ---
        // Includes:
        // - Original 8 listings preserved for eduard, andrei, maria
        // - 8 promoted/featured listings (with Pro 7 Days or Business 30 Days + 7-day StatEvent analytics)
        // - 4 logically deleted/inactive listings (status = 'inactiv') for admin moderation testing
        // - 2 free-plan users with 1 listing each (diana.munteanu, catalin.nistor) & 2 users with 0 listings (sorina, razvan)
        $listingsData = [
            // --- Eduard (Admin, Suceava) — 2 original IT listings ---
            [
                'email' => 'eduard@master.usv',
                'category' => 'Meditații IT & Rețelistică',
                'title' => 'Meditații Programare Java și JADE',
                'description' => 'Ofer explicații practice pentru programare orientată pe obiecte, concepte JADE, multithreading și lucrul cu colecții.',
                'price' => 80,
                'priceType' => 'pe oră',
                'city' => 'Suceava',
                'status' => 'activ',
                'views_count' => 34,
                'is_featured' => false,
            ],
            [
                'email' => 'eduard@master.usv',
                'category' => 'Dezvoltare Web & Mobile',
                'title' => 'Dezvoltare aplicații web (Laravel & Next.js)',
                'description' => 'Construiesc platforme web full-stack folosind Next.js pe frontend și Laravel (sau Express/Python) pe backend. Integrare baze de date MySQL/PostgreSQL.',
                'price' => 1500,
                'priceType' => 'fix',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 62,
                'is_featured' => false,
            ],

            // --- Andrei (Pro 7 Days, Suceava) — 3 original Gaming listings + 1 new ---
            [
                'email' => 'andrei@example.com',
                'category' => 'Gaming & Game Dev',
                'title' => 'Scripturi C# și mecanici Unity 3D',
                'description' => 'Te ajut să implementezi un New Input System, controllere de cameră third-person/first-person și animații pentru jocuri low-poly în Unity.',
                'price' => 100,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 45,
                'is_featured' => true,
                'plan' => 'pro',
                'position' => 2,
            ],
            [
                'email' => 'andrei@example.com',
                'category' => 'Gaming & Game Dev',
                'title' => 'Asistență modare și server SA-MP',
                'description' => 'Te ajut să îți configurezi propriul server de GTA San Andreas Multiplayer, să instalezi moduri de client și să rezolvi problemele tehnice.',
                'price' => 50,
                'priceType' => 'fix',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 19,
                'is_featured' => false,
            ],
            [
                'email' => 'andrei@example.com',
                'category' => 'Gaming & Game Dev',
                'title' => 'Ghid farming Metin2 (Server 2009)',
                'description' => 'Consultanță pentru build-uri de Războinic Corp la nivel mic (32+), rute de farming optime și strategii pentru resetarea abilităților.',
                'price' => 20,
                'priceType' => 'fix',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 28,
                'is_featured' => false,
            ],
            [
                'email' => 'andrei@example.com',
                'category' => 'Gaming & Game Dev',
                'title' => 'Configurare server Minecraft cu plugin-uri custom',
                'description' => 'Setup complet Paper/Spigot, permisiuni LuckPerms, protecție anti-cheat și optimizare TPS pentru comunități de până la 100 de jucători.',
                'price' => 180,
                'priceType' => 'pe lucrare',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 24,
                'is_featured' => false,
            ],

            // --- Maria (Business 30 Days, Botoșani) — 3 original Gastronomy/Cleaning + 2 new ---
            [
                'email' => 'maria@example.com',
                'category' => 'Gastronomie',
                'title' => 'Preparare deserturi: Iaurt Stracciatella de casă',
                'description' => 'Prepar la comandă iaurt stracciatella 100% natural și alte deserturi de casă proaspete.',
                'price' => 45,
                'priceType' => 'fix',
                'city' => 'Botoșani',
                'status' => 'activ',
                'views_count' => 27,
                'is_featured' => false,
            ],
            [
                'email' => 'maria@example.com',
                'category' => 'Gastronomie',
                'title' => 'Meniu complet: Pui cu sos de usturoi și piure',
                'description' => 'Gătesc la domiciliul clientului mâncare tradițională. Specialitatea casei: pulpe de pui cu sos cremos de usturoi, piure și macaroane cu lapte.',
                'price' => 120,
                'priceType' => 'pe lucrare',
                'city' => 'Botoșani',
                'status' => 'activ',
                'views_count' => 31,
                'is_featured' => false,
            ],
            [
                'email' => 'maria@example.com',
                'category' => 'Curățenie & Casă',
                'title' => 'Servicii de curățenie generală',
                'description' => 'Ofer servicii de curățenie de întreținere pentru apartamente cu 2 și 3 camere.',
                'price' => 40,
                'priceType' => 'pe oră',
                'city' => 'Botoșani',
                'status' => 'activ',
                'views_count' => 26,
                'is_featured' => true,
                'plan' => 'business',
                'position' => 1,
            ],
            [
                'email' => 'maria@example.com',
                'category' => 'Gastronomie',
                'title' => 'Platouri festive și aperitive pentru evenimente mici',
                'description' => 'Pregătesc platouri reci și calde pentru aniversări, botezuri sau mese în familie (10–30 persoane), cu ingrediente locale proaspete.',
                'price' => 350,
                'priceType' => 'pe lucrare',
                'city' => 'Botoșani',
                'status' => 'activ',
                'views_count' => 18,
                'is_featured' => false,
            ],
            [
                'email' => 'maria@example.com',
                'category' => 'Curățenie & Casă',
                'title' => 'Curățenie după constructor (apartamente și case)',
                'description' => 'Îndepărtare praf fin, spălare geamuri, igienizare băi și bucătării după renovare. Echipamente și soluții profesionale incluse.',
                'price' => 450,
                'priceType' => 'pe lucrare',
                'city' => 'Suceava',
                'status' => 'inactiv',
                'views_count' => 12,
                'is_featured' => false,
            ],

            // --- Elena Dumitrescu (Business 30 Days, Iași) — Design & Foto-Video ---
            [
                'email' => 'elena.dumitrescu@example.com',
                'category' => 'Design & Foto-Video',
                'title' => 'Identitate vizuală completă (Logo + Brand Book)',
                'description' => 'Creez logo-uri memorabile, paletă cromatică, tipografie și ghid de brand pentru afaceri locale și startup-uri. Livrare în formate vectoriale.',
                'price' => 950,
                'priceType' => 'fix',
                'city' => 'Iași',
                'status' => 'activ',
                'views_count' => 54,
                'is_featured' => true,
                'plan' => 'business',
                'position' => 1,
            ],
            [
                'email' => 'elena.dumitrescu@example.com',
                'category' => 'Design & Foto-Video',
                'title' => 'Design UI/UX în Figma pentru site-uri și aplicații mobile',
                'description' => 'Realizez wireframe-uri, prototipuri interactive și design system complet în Figma, gata de predat echipei de dezvoltare.',
                'price' => 140,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 39,
                'is_featured' => false,
            ],
            [
                'email' => 'elena.dumitrescu@example.com',
                'category' => 'Fotografie & Editare Video',
                'title' => 'Ședință foto produs pentru magazine online (eCommerce)',
                'description' => 'Fotografii clare pe fundal alb sau lifestyle, retușate profesional, optimizate pentru eMAG, Shopify sau Instagram.',
                'price' => 300,
                'priceType' => 'pe lucrare',
                'city' => 'Iași',
                'status' => 'activ',
                'views_count' => 22,
                'is_featured' => false,
            ],
            [
                'email' => 'elena.dumitrescu@example.com',
                'category' => 'Design & Foto-Video',
                'title' => 'Pachet grafică Social Media (15 postări + 5 stories)',
                'description' => 'Template-uri personalizate în Canva și Adobe Illustrator pentru promovare consecventă pe Instagram, Facebook și TikTok.',
                'price' => 420,
                'priceType' => 'fix',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 17,
                'is_featured' => false,
            ],

            // --- Alexandru Marinescu (Business 30 Days, Cluj-Napoca) — IT & Web/Mobile ---
            [
                'email' => 'alex.marinescu@example.com',
                'category' => 'Dezvoltare Web & Mobile',
                'title' => 'Magazin online la cheie (WooCommerce / Shopify)',
                'description' => 'Implementare completă cu plăți online (Netopia/Stripe), integrare curieri (FAN Courier, Sameday), facturare automată și optimizare SEO.',
                'price' => 2400,
                'priceType' => 'fix',
                'city' => 'Cluj-Napoca',
                'status' => 'activ',
                'views_count' => 71,
                'is_featured' => true,
                'plan' => 'business',
                'position' => 2,
            ],
            [
                'email' => 'alex.marinescu@example.com',
                'category' => 'IT & Programare',
                'title' => 'Audit securitate și optimizare performanță Laravel',
                'description' => 'Analiză interogări SQL (N+1), configurare Redis cache, protecție OWASP și îmbunătățire timp de răspuns sub 150ms.',
                'price' => 180,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 29,
                'is_featured' => false,
            ],
            [
                'email' => 'alex.marinescu@example.com',
                'category' => 'Dezvoltare Web & Mobile',
                'title' => 'Aplicație mobilă cross-platform iOS & Android (Flutter)',
                'description' => 'Dezvolt MVP-uri și aplicații de business cu notificări push, autentificare securizată și publicare în App Store & Google Play.',
                'price' => 3800,
                'priceType' => 'fix',
                'city' => 'Cluj-Napoca',
                'status' => 'activ',
                'views_count' => 41,
                'is_featured' => false,
            ],
            [
                'email' => 'alex.marinescu@example.com',
                'category' => 'IT & Programare',
                'title' => 'Automatizări Python, scraping date și scripturi Excel',
                'description' => 'Scapă de munca repetitivă: extragere date din PDF/web, generare automată de rapoarte Excel și integrări API.',
                'price' => 450,
                'priceType' => 'pe lucrare',
                'city' => 'Remote',
                'status' => 'inactiv',
                'views_count' => 15,
                'is_featured' => false,
            ],

            // --- Ioana Radu (Pro 7 Days, București) — Educație & Meditații ---
            [
                'email' => 'ioana.radu@example.com',
                'category' => 'Educație & Meditații',
                'title' => 'Meditații Matematică pentru Bacalaureat și Evaluare Națională',
                'description' => 'Profesor cu 8 ani experiență. Explicații clare, fișe de lucru structurate pe capitole și simulări lunare cu feedback detaliat.',
                'price' => 110,
                'priceType' => 'pe oră',
                'city' => 'București',
                'status' => 'activ',
                'views_count' => 58,
                'is_featured' => true,
                'plan' => 'pro',
                'position' => 3,
            ],
            [
                'email' => 'ioana.radu@example.com',
                'category' => 'Educație & Meditații',
                'title' => 'Pregătire Limba Engleză Cambridge (B2 First / C1 Advanced)',
                'description' => 'Ședințe individuale sau în grupe de 2 elevi, accent pe Speaking, Writing și strategii de examen. Materiale digitale incluse.',
                'price' => 95,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 33,
                'is_featured' => false,
            ],
            [
                'email' => 'ioana.radu@example.com',
                'category' => 'Meditații IT & Rețelistică',
                'title' => 'Pregătire Informatică C++ (BAC & Admitere Facultate)',
                'description' => 'Algoritmică, backtracking, grafuri, programare dinamică și rezolvarea subiectelor de admitere de la UPB și UBB.',
                'price' => 120,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 44,
                'is_featured' => false,
            ],

            // --- Mihai Gheorghe (Business 30 Days, Brașov) — Instalații & Auto ---
            [
                'email' => 'mihai.gheorghe@example.com',
                'category' => 'Instalații & Reparații',
                'title' => 'Electrician autorizat ANRE — intervenții și tablouri electrice',
                'description' => 'Înlocuire tablouri electrice cu siguranțe diferențiale, montaj prize, corpuri de iluminat și verificare împământare în Brașov și împrejurimi.',
                'price' => 150,
                'priceType' => 'pe lucrare',
                'city' => 'Brașov',
                'status' => 'activ',
                'views_count' => 63,
                'is_featured' => true,
                'plan' => 'business',
                'position' => 2,
            ],
            [
                'email' => 'mihai.gheorghe@example.com',
                'category' => 'Instalații & Reparații',
                'title' => 'Montaj mobilier IKEA, JYSK și bucătării la comandă',
                'description' => 'Asamblare rapidă și curată pentru dulapuri, paturi, biblioteci și suspendare corpuri cu scule profesionale și nivelă laser.',
                'price' => 200,
                'priceType' => 'pe lucrare',
                'city' => 'Brașov',
                'status' => 'activ',
                'views_count' => 25,
                'is_featured' => false,
            ],
            [
                'email' => 'mihai.gheorghe@example.com',
                'category' => 'Instalații & Reparații',
                'title' => 'Instalator sanitar — montaj baterii, boilere și centrale',
                'description' => 'Desfundări, înlocuire robinete, racordare mașini de spălat și reparații scurgeri cu garanție pentru manoperă.',
                'price' => 130,
                'priceType' => 'pe lucrare',
                'city' => 'Brașov',
                'status' => 'activ',
                'views_count' => 30,
                'is_featured' => false,
            ],
            [
                'email' => 'mihai.gheorghe@example.com',
                'category' => 'Auto & Transport',
                'title' => 'Diagnoză auto computerizată multimarcă la domiciliu',
                'description' => 'Citire și ștergere erori OBD2, verificare parametri DPF/injectoare și inspecție pre-achiziție mașină second-hand.',
                'price' => 100,
                'priceType' => 'fix',
                'city' => 'Brașov',
                'status' => 'activ',
                'views_count' => 21,
                'is_featured' => false,
            ],

            // --- Cristina Stanciu (Pro 7 Days, Timișoara) — Sănătate & Fitness ---
            [
                'email' => 'cristina.stanciu@example.com',
                'category' => 'Sănătate & Fitness',
                'title' => 'Antrenor personal fitness & slăbire sănătoasă (sală sau online)',
                'description' => 'Program personalizat de antrenament, monitorizare săptămânală a progresului și ghid de nutriție adaptat stilului tău de viață.',
                'price' => 120,
                'priceType' => 'pe oră',
                'city' => 'Timișoara',
                'status' => 'activ',
                'views_count' => 49,
                'is_featured' => true,
                'plan' => 'pro',
                'position' => 3,
            ],
            [
                'email' => 'cristina.stanciu@example.com',
                'category' => 'Sănătate & Fitness',
                'title' => 'Plan alimentar personalizat și consultanță nutriție sportivă',
                'description' => 'Meniu complet pe 4 săptămâni cu rețete rapide, listă de cumpărături și calcul caloric pentru masă musculară sau definire.',
                'price' => 250,
                'priceType' => 'fix',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 28,
                'is_featured' => false,
            ],
            [
                'email' => 'cristina.stanciu@example.com',
                'category' => 'Sănătate & Fitness',
                'title' => 'Ședințe de stretching și mobilitate pentru munca la birou',
                'description' => 'Exerciții ghidate online (45 min) pentru reducerea durerilor lombare și cervicale cauzate de statul prelungit pe scaun.',
                'price' => 70,
                'priceType' => 'pe oră',
                'city' => 'Remote',
                'status' => 'inactiv',
                'views_count' => 9,
                'is_featured' => false,
            ],

            // --- Vlad Moldovan (Pro 7 Days, Suceava) — Auto & Transport ---
            [
                'email' => 'vlad.moldovan@example.com',
                'category' => 'Auto & Transport',
                'title' => 'Transport mobilă și mutări apartamente cu dubă 3.5t',
                'description' => 'Efectuez mutări locale în Suceava și curse naționale. Asigur folie de protecție, chingi de ancorare și opțional echipă de manipulare.',
                'price' => 180,
                'priceType' => 'pe lucrare',
                'city' => 'Suceava',
                'status' => 'activ',
                'views_count' => 46,
                'is_featured' => true,
                'plan' => 'pro',
                'position' => 4,
            ],
            [
                'email' => 'vlad.moldovan@example.com',
                'category' => 'Auto & Transport',
                'title' => 'Detailing auto interior — curățare injecție-extracție tapițerie',
                'description' => 'Spălare profesională scaune, banchete, mochetă, plafon și igienizare sistem climatizare cu ozon.',
                'price' => 280,
                'priceType' => 'fix',
                'city' => 'Suceava',
                'status' => 'activ',
                'views_count' => 35,
                'is_featured' => false,
            ],
            [
                'email' => 'vlad.moldovan@example.com',
                'category' => 'Auto & Transport',
                'title' => 'Debarasare mobilă veche și electrocasnice uzate',
                'description' => 'Ridicare rapidă de la etaj și transport la centre autorizate de reciclare în Suceava și Fălticeni.',
                'price' => 150,
                'priceType' => 'pe lucrare',
                'city' => 'Suceava',
                'status' => 'activ',
                'views_count' => 16,
                'is_featured' => false,
            ],

            // --- Raluca Diaconu (Pro 7 Days, Iași) — Foto-Video & Educație ---
            [
                'email' => 'raluca.diaconu@example.com',
                'category' => 'Fotografie & Editare Video',
                'title' => 'Editare video YouTube, TikTok & Instagram Reels',
                'description' => 'Montaj dinamic în Premiere Pro & DaVinci Resolve, subtitrări animate, color grading și sound design. Livrare în 48h.',
                'price' => 120,
                'priceType' => 'pe lucrare',
                'city' => 'Remote',
                'status' => 'activ',
                'views_count' => 42,
                'is_featured' => false,
            ],
            [
                'email' => 'raluca.diaconu@example.com',
                'category' => 'Fotografie & Editare Video',
                'title' => 'Fotograf evenimente: cununie civilă, botez și petreceri private',
                'description' => 'Galerie online privată cu toate fotografiile editate în maxim 7 zile lucrătoare, plus 20 de fotografii livrate a doua zi.',
                'price' => 850,
                'priceType' => 'pe lucrare',
                'city' => 'Iași',
                'status' => 'activ',
                'views_count' => 37,
                'is_featured' => false,
            ],
            [
                'email' => 'raluca.diaconu@example.com',
                'category' => 'Educație & Meditații',
                'title' => 'Meditații Limba Română — eseuri și gramatică BAC',
                'description' => 'Scheme logice ușor de reținut pentru toate operele din programă, corectare eseuri și pregătire intensivă.',
                'price' => 85,
                'priceType' => 'pe oră',
                'city' => 'Iași',
                'status' => 'activ',
                'views_count' => 23,
                'is_featured' => false,
            ],

            // --- Bogdan Enache (Pro 7 Days, București) — IT & Rețelistică + Reparații ---
            [
                'email' => 'bogdan.enache@example.com',
                'category' => 'Meditații IT & Rețelistică',
                'title' => 'Configurare rețele Wi-Fi, routere MikroTik și camere supraveghere',
                'description' => 'Optimizare semnal Wi-Fi în apartamente/birouri, cablare structurată, VPN pentru munca remote și montaj sisteme CCTV.',
                'price' => 220,
                'priceType' => 'pe lucrare',
                'city' => 'București',
                'status' => 'activ',
                'views_count' => 33,
                'is_featured' => false,
            ],
            [
                'email' => 'bogdan.enache@example.com',
                'category' => 'IT & Programare',
                'title' => 'Curățare praf laptop/PC, înlocuire pastă termică și upgrade SSD',
                'description' => 'Mentenanță completă pentru laptopuri de gaming și workstation-uri, instalare sistem de operare și migrare date fără pierderi.',
                'price' => 140,
                'priceType' => 'fix',
                'city' => 'București',
                'status' => 'activ',
                'views_count' => 41,
                'is_featured' => false,
            ],
            [
                'email' => 'bogdan.enache@example.com',
                'category' => 'Instalații & Reparații',
                'title' => 'Montaj aer condiționat și igienizare unități split',
                'description' => 'Instalare cu traseu frigorific de cupru, vidarea instalației și curățare profesională a filtrelor și turbinei.',
                'price' => 550,
                'priceType' => 'pe lucrare',
                'city' => 'București',
                'status' => 'inactiv',
                'views_count' => 14,
                'is_featured' => false,
            ],

            // --- Diana Munteanu (Free plan, Sibiu — 1 listing to demonstrate free quota) ---
            [
                'email' => 'diana.munteanu@example.com',
                'category' => 'Gastronomie',
                'title' => 'Torturi artizanale și candy bar cu ingrediente naturale',
                'description' => 'Realizez torturi personalizate cu cremă de mascarpone, fructe proaspete și ciocolată belgiană, fără premixuri.',
                'price' => 160,
                'priceType' => 'pe lucrare',
                'city' => 'Sibiu',
                'status' => 'activ',
                'views_count' => 29,
                'is_featured' => false,
            ],

            // --- Cătălin Nistor (Free plan, Oradea — 1 listing to demonstrate free quota) ---
            [
                'email' => 'catalin.nistor@example.com',
                'category' => 'Curățenie & Casă',
                'title' => 'Întreținere grădini, tuns gazon și toaletare pomi fructiferi',
                'description' => 'Servicii sezoniere complete pentru curți și grădini în Oradea și zona metropolitană: tuns gazon, erbicidat și curățare alei.',
                'price' => 60,
                'priceType' => 'pe oră',
                'city' => 'Oradea',
                'status' => 'activ',
                'views_count' => 20,
                'is_featured' => false,
            ],
        ];

        // Seed listings + active Promotions & 7-day StatEvent analytics for featured ones
        $impressionProfiles = [
            [8, 12, 10, 15, 18, 14, 21],
            [6, 9, 11, 13, 12, 16, 19],
            [5, 8, 7, 10, 12, 11, 15],
            [4, 6, 8, 7, 9, 10, 12],
        ];
        $clickProfiles = [
            [2, 3, 2, 4, 5, 4, 6],
            [1, 2, 3, 3, 2, 4, 5],
            [1, 2, 1, 2, 3, 2, 4],
            [1, 1, 2, 1, 2, 2, 3],
        ];

        $featuredIndex = 0;
        $statEventRows = [];

        foreach ($listingsData as $item) {
            $provider = $users->get($item['email']);
            $category = $categories->get($item['category']);

            if (! $provider || ! $category) {
                continue;
            }

            $sampleImpressions = [];
            $sampleClicks = [];
            $viewsCount = $item['views_count'];

            if ($item['is_featured']) {
                $profileIdx = $featuredIndex % count($impressionProfiles);
                $sampleImpressions = $impressionProfiles[$profileIdx];
                $sampleClicks = $clickProfiles[$profileIdx];
                $viewsCount = array_sum($sampleClicks);
            }

            $listing = Listing::updateOrCreate(
                [
                    'provider_id' => $provider->id,
                    'title' => $item['title'],
                ],
                [
                    'category_id' => $category->id,
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'priceType' => $item['priceType'],
                    'city' => $item['city'],
                    'status' => $item['status'],
                    'views_count' => $viewsCount,
                    'is_featured' => $item['is_featured'],
                ]
            );

            if ($item['is_featured']) {
                $plan = ($item['plan'] ?? 'pro') === 'business' ? $businessPlan : $proPlan;
                if ($plan) {
                    $this->seedPromotionWithPayment($provider->id, $plan, $listing->id, 6);
                }

                if (! StatEvent::where('listing_id', $listing->id)->where('eventType', 'home_impression')->exists()) {
                    $position = $item['position'] ?? ($featuredIndex + 1);

                    foreach ($sampleImpressions as $offset => $impCount) {
                        $day = now()->subDays(6 - $offset);
                        for ($i = 0; $i < $impCount; $i++) {
                            $statEventRows[] = [
                                'listing_id' => $listing->id,
                                'eventType' => 'home_impression',
                                'resultPosition' => $position,
                                'created_at' => $day,
                                'updated_at' => $day,
                            ];
                        }
                        for ($c = 0; $c < $sampleClicks[$offset]; $c++) {
                            $statEventRows[] = [
                                'listing_id' => $listing->id,
                                'eventType' => 'click',
                                'resultPosition' => null,
                                'created_at' => $day,
                                'updated_at' => $day,
                            ];
                        }
                    }
                }

                $featuredIndex++;
            }
        }

        if (! empty($statEventRows)) {
            foreach (array_chunk($statEventRows, 250) as $chunk) {
                StatEvent::insert($chunk);
            }
        }

        // Seed user-level active Pro plans for multi-listing Pro users without featured listings
        if ($proPlan) {
            foreach (['raluca.diaconu@example.com', 'bogdan.enache@example.com'] as $proEmail) {
                $proUser = $users->get($proEmail);
                if (! $proUser) {
                    continue;
                }

                $this->seedPromotionWithPayment($proUser->id, $proPlan, null, 2);
            }
        }
    }

    private function seedPromotionWithPayment(int $userId, PromotionPlan $plan, ?int $listingId, int $daysOffset): void
    {
        $duration = max(1, (int) $plan->durationDays);
        $attributes = $listingId !== null
            ? ['listing_id' => $listingId, 'status' => 'ACTIVE']
            : ['user_id' => $userId, 'listing_id' => null, 'status' => 'ACTIVE'];

        $promotion = Promotion::updateOrCreate(
            $attributes,
            [
                'plan_id' => $plan->id,
                'user_id' => $userId,
                'startsAt' => now()->subDays(min($daysOffset, $duration - 1)),
                'endsAt' => now()->addDays(max(1, $duration - $daysOffset)),
            ]
        );

        if ((float) $plan->price > 0) {
            Payment::updateOrCreate(
                ['promotion_id' => $promotion->id],
                [
                    'user_id' => $userId,
                    'amount' => $plan->price,
                    'currency' => $plan->currency ?? 'RON',
                    'method' => 'card',
                    'status' => 'COMPLETED',
                    'paidAt' => $promotion->startsAt ?? now(),
                ]
            );
        }
    }
}

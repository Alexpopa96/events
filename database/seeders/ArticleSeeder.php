<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Seeder;

/** Starter guides; safe to re-run (matched by slug), never overwrites edits. */
class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->guides() as $guide) {
            if (Article::where('slug', $guide['slug'])->exists()) {
                continue;
            }

            $category = $guide['category'];
            unset($guide['category']);

            Article::create($guide + [
                'category_id' => $category ? Category::where('slug', $category)->value('id') : null,
                'status' => Article::PUBLISHED,
                'published_at' => now()->subDay(),
            ]);
        }
    }

    private function guides(): array
    {
        return [
            [
                'slug' => 'cum-alegi-fotograful-de-nunta',
                'category' => 'fotograf',
                'title' => 'Cum alegi fotograful de nuntă: 7 lucruri de verificat',
                'excerpt' => 'Portofoliu, stil, contract, livrare și disponibilitate: ce verifici înainte să rezervi fotograful pentru nunta ta, ca să eviți surprizele.',
                'body' => <<<'HTML'
<p>Pozele sunt singurul lucru pe care îl păstrezi după nuntă. De aceea merită să alegi fotograful cu aceeași grijă ca locația. Iată ce verifici, în ordine.</p>
<h2>1. Vezi nunți întregi, nu doar cele mai bune poze</h2>
<p>Un portofoliu cu 20 de fotografii spectaculoase nu arată cum lucrează fotograful o zi întreagă. Cere o galerie completă dintr-o nuntă recentă și uită-te la pozele de grup, la cele din lumină slabă și la momentele spontane.</p>
<h2>2. Alege stilul care ți se potrivește</h2>
<p>Unii fotografi lucrează documentar, discret, alții dirijează cadrele. Niciun stil nu e mai bun, dar trebuie să fie al tău. Spune-i fotografului ce poze îți plac și vezi dacă se regăsește.</p>
<h2>3. Întreabă ce include pachetul</h2>
<ul><li>Câte ore de acoperire, cu pregătirile și ședința foto?</li><li>Vine un singur fotograf sau o echipă?</li><li>Cât costă o oră în plus dacă petrecerea se prelungește?</li><li>Câte fotografii editate primești?</li></ul>
<h2>4. Cere termenul de livrare în scris</h2>
<p>Întreabă când primești pozele și în ce format: galerie online, stick, album tipărit. Un termen clar în contract te scutește de nervi după nuntă.</p>
<h2>5. Citește recenziile și vorbește cu clienți anteriori</h2>
<p>Recenziile verificate arată cum se poartă fotograful în ziua cea mare și cât respectă termenele. Pe EventsHub vezi doar recenzii lăsate de clienți reali.</p>
<h2>6. Încheie un contract</h2>
<p>Contractul trebuie să menționeze data, durata, ce primești, avansul și ce se întâmplă dacă data se schimbă sau fotograful nu poate ajunge. Un fotograf serios nu ocolește contractul.</p>
<h2>7. Verifică disponibilitatea din timp</h2>
<p>Fotografii buni se rezervă cu luni sau chiar un an înainte pentru sâmbetele de vară. Verifică disponibilitatea pentru data ta înainte să te atașezi de un anumit fotograf.</p>
<h2>Următorul pas</h2>
<p>Compară mai mulți fotografi, cere oferte pentru aceeași dată și aceleași condiții și alege cu cap, nu doar după preț.</p>
HTML,
            ],
            [
                'slug' => 'checklist-organizare-nunta',
                'category' => null,
                'title' => 'Checklist organizare nuntă: ce faci și când',
                'excerpt' => 'Un plan simplu pe etape, de la rezervarea locației până în săptămâna nunții, ca să nu uiți nimic important.',
                'body' => <<<'HTML'
<p>Organizarea unei nunți pare uriașă până o împarți pe etape. Folosește lista de mai jos ca punct de plecare și adapteaz-o la data și la bugetul tău.</p>
<h2>Cu 12 luni înainte</h2>
<ul><li>Stabilește bugetul și numărul aproximativ de invitați.</li><li>Alege data și rezervă locația.</li><li>Rezervă fotograful și videograful, cei mai căutați își umplu data repede.</li></ul>
<h2>Cu 9 luni înainte</h2>
<ul><li>Alege formația sau DJ-ul.</li><li>Rezervă cabinetul de cununie sau biserica.</li><li>Începe căutarea rochiei și a costumului.</li></ul>
<h2>Cu 6 luni înainte</h2>
<ul><li>Alege meniul și degustă-l.</li><li>Comandă invitațiile.</li><li>Rezervă florăria și decorul.</li></ul>
<h2>Cu 3 luni înainte</h2>
<ul><li>Trimite invitațiile.</li><li>Comandă tortul și mărturiile.</li><li>Confirmă toți furnizorii în scris.</li></ul>
<h2>În ultima lună</h2>
<ul><li>Finalizează lista de invitați și planul meselor.</li><li>Stabilește programul zilei cu fiecare furnizor.</li><li>Pregătește plățile rămase, în plicuri sau transferuri programate.</li></ul>
<h2>Cu o săptămână înainte</h2>
<p>Reconfirmă orele cu fotograful, formația, locația și transportul, apoi odihnește-te. Restul e deja rezolvat.</p>
HTML,
            ],
            [
                'slug' => 'cum-compari-ofertele-de-la-furnizori',
                'category' => null,
                'title' => 'Cum compari ofertele de la furnizori fără să plătești în plus',
                'excerpt' => 'Același preț poate include lucruri foarte diferite. Învață să compari ofertele corect, punct cu punct, înainte să rezervi.',
                'body' => <<<'HTML'
<p>Două oferte cu același preț pot fi foarte diferite. Ca să compari corect, cere de la toți furnizorii aceleași informații și pune-le una lângă alta.</p>
<h2>Dă tuturor aceleași detalii</h2>
<p>Data, locația, numărul de invitați, durata și orice cerință specială. Dacă fiecare furnizor primește alte date, ofertele nu se mai pot compara.</p>
<h2>Verifică ce este inclus</h2>
<p>Întreabă despre deplasare, ore suplimentare, echipamente, montaj, taxe și TVA. Un preț mic poate ascunde costuri care apar după.</p>
<h2>Compară avansul și condițiile de anulare</h2>
<p>Află cât plătești la rezervare, când se achită restul și ce se întâmplă dacă amâni sau anulezi. Cere totul în scris.</p>
<h2>Citește recenziile</h2>
<p>Prețul contează, dar punctualitatea și comunicarea contează la fel de mult. Recenziile verificate arată cum a decurs colaborarea pentru alți clienți.</p>
<h2>Cere oferte de la mai mulți furnizori</h2>
<p>Cea mai simplă metodă este o cerere de ofertă: descrii evenimentul o singură dată, iar furnizorii disponibili îți trimit oferte pe care le compari într-un singur loc.</p>
HTML,
            ],
        ];
    }
}

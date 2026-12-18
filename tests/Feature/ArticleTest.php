<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function article(array $overrides = []): Article
    {
        return Article::create($overrides + [
            'slug' => 'ghid-test',
            'title' => 'Ghid test',
            'excerpt' => 'Rezumat scurt al ghidului.',
            'body' => '<p>Intro.</p><h2>Prima secțiune</h2><p>Text lung de test pentru ghid, destul cât să treacă.</p>',
            'status' => Article::PUBLISHED,
            'published_at' => now()->subHour(),
        ]);
    }

    public function test_published_guide_has_article_schema_toc_ids_and_is_in_the_sitemap(): void
    {
        $this->article();

        $this->get('/ghiduri/ghid-test')
            ->assertOk()
            ->assertSee('"@type":"Article"', false)
            ->assertSee('<link rel="canonical" href="'.url('/ghiduri/ghid-test').'">', false)
            ->assertSee('id=\"prima-sectiune\"', false);

        $this->get('/sitemap.xml')->assertSee(url('/ghiduri/ghid-test'), false);
    }

    public function test_drafts_and_scheduled_guides_are_hidden(): void
    {
        $this->article(['slug' => 'ciorna', 'status' => Article::DRAFT, 'published_at' => null]);
        $this->article(['slug' => 'programat', 'published_at' => now()->addDay()]);

        $this->get('/ghiduri/ciorna')->assertNotFound();
        $this->get('/ghiduri/programat')->assertNotFound();
        $this->get('/ghiduri')->assertOk()->assertDontSee('ciorna');
        $this->get('/sitemap.xml')->assertDontSee('/ghiduri/ciorna', false)->assertDontSee('/ghiduri/programat', false);
    }

    public function test_scripts_are_stripped_from_the_body(): void
    {
        $this->article(['body' => '<p>Ok</p><script>alert(1)</script><h2>Titlu</h2><p>Text de umplutură suficient de lung pentru validare.</p>']);

        $this->get('/ghiduri/ghid-test')->assertDontSee('alert(1)', false);
    }

    public function test_only_platform_admins_manage_guides(): void
    {
        $this->get('/administration/articles')->assertRedirect();

        $client = User::factory()->create();
        $this->actingAs($client)->get('/administration/articles')->assertForbidden();
    }

    public function test_admin_creates_a_guide_and_the_slug_comes_from_the_title(): void
    {
        $category = Category::create(['slug' => 'fotograf', 'name' => 'Fotograf', 'is_active' => true]);

        $this->actingAs($this->admin())->post('/administration/articles', [
            'title' => 'Cât costă un fotograf?',
            'excerpt' => 'Rezumat.',
            'body' => '<p>'.str_repeat('Text ', 20).'</p>',
            'category_id' => $category->id,
            'status' => 'published',
        ])->assertRedirect();

        $article = Article::firstOrFail();
        $this->assertSame('cat-costa-un-fotograf', $article->slug);
        $this->assertNotNull($article->published_at);
        $this->get('/ghiduri/cat-costa-un-fotograf')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('category.name', 'Fotograf')->where('category.url', url('/categorii/fotograf')));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(ArticleSeeder::class);
        $this->seed(ArticleSeeder::class);

        $this->assertSame(3, Article::count());
    }
}

<?php
namespace Tests\Feature\Developer;
use Tests\TestCase;
class DocumentationTest extends TestCase {
    public function test_all_documentation_pages_are_public(): void {
        $this->withoutVite();
        config(['hrz_api.enabled'=>false]);
        foreach (['index','quickstart','authentication','roblox','rate-limits','errors'] as $page) {
            $this->get(route('developer.docs.'.$page))->assertOk();
        }
    }
    public function test_roblox_contract_is_documented(): void {
        $this->withoutVite();
        $this->get(route('developer.docs.roblox'))->assertOk()->assertSee('/api/v1/roblox/lookup')->assertSee('X-API-Key')->assertSee('data.avatar');
    }
    public function test_unknown_documentation_page_is_not_found(): void {
        $this->get('/developers/docs/unknown')->assertNotFound();
    }
}

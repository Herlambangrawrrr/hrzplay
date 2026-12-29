<?php
namespace App\Http\Controllers\Developer;
use App\Http\Controllers\Controller;
use Illuminate\View\View;
final class DocumentationController extends Controller {
    public function index(): View { return $this->show('index'); }
    public function show(string $page): View {
        abort_unless(in_array($page, ['index','quickstart','authentication','roblox','rate-limits','errors'], true), 404);
        return view('developer.docs.'.$page);
    }
}

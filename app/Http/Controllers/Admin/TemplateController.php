<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View { return view('admin.templates',['types'=>DocumentType::with('template')->orderBy('sort_order')->get()]); }

    public function store(Request $request): RedirectResponse
    {
        $data=$request->validate([
            'name'=>'required|string|min:4|max:120|unique:document_types,name',
            'description'=>'required|string|min:15|max:700',
        ]);
        if (preg_match('/cedula|community.tax|\bctc\b|business.{0,15}clearance/i', $data['name'])) {
            return back()->withErrors(['name'=>'Cedula and business-related clearance issuance require separate authorized procedures; these cannot be added as ordinary printable services.'])->withInput();
        }
        $slug=Str::slug($data['name']);
        if ($slug === '') {
            return back()->withErrors(['name'=>'Document name must include letters or numbers that form a valid URL.'])->withInput();
        }
        if (DocumentType::where('slug',$slug)->exists()) {
            return back()->withErrors(['name'=>'This service name generates a slug that already exists.'])->withInput();
        }
        $type=DocumentType::create([
            'slug'=>$slug, 'name'=>$data['name'], 'description'=>$data['description'],
            'sort_order'=>(int) DocumentType::max('sort_order')+1,
            'is_printable'=>true, 'is_active'=>false,
        ]);
        $type->template()->create([
            'title'=>strtoupper($type->name),
            'body'=>'This is to certify that {{name}}, of {{address}}, has requested this document for {{purpose}}. The barangay must verify this applicant and replace this draft with the approved certificate wording before enabling the service.',
            'footer'=>'DRAFT TEMPLATE: requires official approval before use.',
        ]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'document_type_created','details'=>['document_type_id'=>$type->id]]);
        return back()->with('success','New service created disabled. Edit and approve its template before enabling public applications.');
    }

    public function update(Request $request, DocumentType $type): RedirectResponse
    {
        abort_unless($type->is_printable,403);
        $data=$request->validate(['title'=>'required|string|max:150','body'=>'required|string|min:30|max:6000','footer'=>'nullable|string|max:1000']);
        $type->template()->updateOrCreate([], $data);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'template_updated','details'=>['document_type_id'=>$type->id]]);
        return back()->with('success','Template saved. Verify legal wording and print layout with the barangay before issuing documents.');
    }

    public function toggle(Request $request, DocumentType $type): RedirectResponse
    {
        $type->update(['is_active'=>!$type->is_active]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'document_type_toggled','details'=>['document_type_id'=>$type->id,'is_active'=>$type->is_active]]);
        return back()->with('success','Document service availability updated.');
    }
}

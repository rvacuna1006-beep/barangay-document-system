<?php

namespace Database\Seeders;

use App\Models\BarangaySetting;
use App\Models\DocumentType;
use App\Models\PrivacyNoticeVersion;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $setting = BarangaySetting::firstOrCreate([], [
            'name' => 'Barangay Name Not Configured',
            'signatory_title' => 'Punong Barangay',
            'privacy_notice' => 'The barangay collects the information necessary to evaluate and process the document you request. Only authorized personnel may access your application. Contact the barangay hall for privacy inquiries, corrections, and applicable retention information. This notice must be reviewed and customized by the barangay before production use.',
        ]);

        // Version 1.0 starts from the notice text in barangay settings; the DPO
        // must review and publish an approved version before production use.
        if (PrivacyNoticeVersion::doesntExist()) {
            PrivacyNoticeVersion::create([
                'version' => '1.0',
                'title' => 'Barangay privacy notice',
                'body' => $setting->privacy_notice,
                'summary' => 'Initial notice seeded from barangay settings. Review and replace with the approved barangay notice.',
                'effective_at' => now(),
                'is_active' => true,
            ]);
        }

        $types = [
            ['slug'=>'barangay-clearance','name'=>'Barangay Clearance','description'=>'Request an ordinary barangay clearance. Business-related clearances are excluded pending coordination with the city/municipality.','is_printable'=>true,'sort_order'=>1],
            ['slug'=>'certificate-of-residency','name'=>'Certificate of Residency','description'=>'Request certification of residence, subject to staff verification.','is_printable'=>true,'sort_order'=>2],
            ['slug'=>'certificate-of-indigency','name'=>'Certificate of Indigency','description'=>'Request certification for social assistance or other approved purposes.','is_printable'=>true,'sort_order'=>3],
            ['slug'=>'cedula-preparation','name'=>'Cedula Information Intake','description'=>'Submit information for Community Tax Certificate processing. This system DOES NOT issue an official cedula.','is_printable'=>false,'sort_order'=>4,
             'extra_fields'=>[
                 ['key'=>'occupation','label'=>'Occupation','required'=>true],
                 ['key'=>'citizenship','label'=>'Citizenship','required'=>true],
             ]],
            // Phase 1: Resident Certificates & Clearances
            ['slug'=>'good-moral-character','name'=>'Certificate of Good Moral Character','description'=>'Certifies good standing and no derogatory record in the community for school, work, or legal use.','is_printable'=>true,'sort_order'=>5,
             'extra_fields'=>[
                 ['key'=>'school_or_employer','label'=>'School or Employer','required'=>true],
                 ['key'=>'purpose_detail','label'=>'Specific Purpose','required'=>true],
             ]],
            ['slug'=>'certificate-of-appearance','name'=>'Certificate of Appearance','description'=>'Certifies appearance at the barangay for official business or visits.','is_printable'=>true,'sort_order'=>6,
             'extra_fields'=>[
                 ['key'=>'visited_office','label'=>'Office/Department Visited','required'=>true],
                 ['key'=>'visit_date','label'=>'Date of Visit','required'=>true],
                 ['key'=>'visit_purpose','label'=>'Purpose of Visit','required'=>true],
             ]],
            ['slug'=>'single-status','name'=>'Certificate of Single Status / Cohabitation','description'=>'Certifies civil status as single or cohabitation details.','is_printable'=>true,'sort_order'=>7,
             'extra_fields'=>[
                 ['key'=>'spouse_name','label'=>'Spouse/Partner Name (if cohabiting)','required'=>false],
                 ['key'=>'cohabitation_since','label'=>'Cohabitation Since (YYYY-MM-DD)','required'=>false],
             ]],
            ['slug'=>'solo-parent-endorsement','name'=>'Solo Parent Endorsement','description'=>'Endorsement for solo parent benefits under RA 8972.','is_printable'=>true,'sort_order'=>8,
             'extra_fields'=>[
                 ['key'=>'solo_parent_id','label'=>'Solo Parent ID Number','required'=>true],
                 ['key'=>'children_count','label'=>'Number of Children','required'=>true],
                 ['key'=>'children_ages','label'=>'Children Ages (comma-separated)','required'=>true],
             ]],
            ['slug'=>'senior-citizen-endorsement','name'=>'Senior Citizen Endorsement','description'=>'Endorsement for senior citizen benefits under RA 9994.','is_printable'=>true,'sort_order'=>9,
             'extra_fields'=>[
                 ['key'=>'senior_id','label'=>'Senior Citizen ID Number','required'=>true],
                 ['key'=>'birth_date_verification','label'=>'Birth Date Verification','required'=>true],
             ]],
            ['slug'=>'pwd-endorsement','name'=>'PWD Endorsement','description'=>'Endorsement for persons with disability benefits under RA 10754.','is_printable'=>true,'sort_order'=>10,
             'extra_fields'=>[
                 ['key'=>'pwd_id','label'=>'PWD ID Number','required'=>true],
                 ['key'=>'disability_type','label'=>'Type of Disability','required'=>true],
             ]],
            ['slug'=>'certificate-of-income','name'=>'Certificate of Income / Low Income','description'=>'Certifies income level for scholarships, fee waivers, or social assistance.','is_printable'=>true,'sort_order'=>11,
             'extra_fields'=>[
                 ['key'=>'monthly_income','label'=>'Monthly Income (PHP)','required'=>true],
                 ['key'=>'income_source','label'=>'Source of Income','required'=>true],
                 ['key'=>'household_size','label'=>'Household Size','required'=>true],
             ]],
            ['slug'=>'no-derogatory-record','name'=>'Certificate of No Derogatory Record','description'=>'Certifies no derogatory record or pending cases in the barangay.','is_printable'=>true,'sort_order'=>12,
             'extra_fields'=>[
                 ['key'=>'purpose_detail','label'=>'Specific Purpose','required'=>true],
             ]],
        ];
        foreach ($types as $data) {
            $type = DocumentType::firstOrCreate(['slug'=>$data['slug']], $data);
            if ($type->is_printable) {
                $body = match ($type->slug) {
                    'certificate-of-residency' => "This is to certify that {{name}}, of legal address {{address}}, is a resident of this barangay, subject to verification of the barangay records.\n\nThis certificate is issued upon request for {{purpose}}.",
                    'certificate-of-indigency' => "This is to certify that {{name}}, residing at {{address}}, has requested a Certificate of Indigency for {{purpose}}. This document is issued only after the barangay verifies the applicant's eligibility.",
                    'good-moral-character' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, is known to this barangay to be of good moral character and has no derogatory record.\n\nThis certification is issued upon request of the applicant for {{purpose_detail}} at {{school_or_employer}}.\n\nThis certification is valid only for the purpose stated above.",
                    'certificate-of-appearance' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, personally appeared at this barangay office on {{visit_date}}.\n\nOffice/Department Visited: {{visited_office}}\nPurpose of Visit: {{visit_purpose}}\n\nThis certification is issued upon request for {{purpose}}.",
                    'single-status' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, is single and has no record of marriage in this barangay.\n\n{{cohabitation_info}}\n\nThis certification is issued upon request for {{purpose}}.",
                    'solo-parent-endorsement' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, is a registered solo parent under RA 8972.\n\nSolo Parent ID: {{solo_parent_id}}\nNumber of Children: {{children_count}}\nChildren Ages: {{children_ages}}\n\nThis endorsement is issued upon request for {{purpose}}.",
                    'senior-citizen-endorsement' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, is a registered senior citizen under RA 9994.\n\nSenior Citizen ID: {{senior_id}}\nBirth Date Verified: {{birth_date_verification}}\n\nThis endorsement is issued upon request for {{purpose}}.",
                    'pwd-endorsement' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, is a registered person with disability under RA 10754.\n\nPWD ID: {{pwd_id}}\nType of Disability: {{disability_type}}\n\nThis endorsement is issued upon request for {{purpose}}.",
                    'certificate-of-income' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, has a monthly income of {{monthly_income}} PHP from {{income_source}}.\n\nHousehold Size: {{household_size}}\n\nThis certification is issued upon request for {{purpose}}.",
                    'no-derogatory-record' => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, has no derogatory record or pending blotter case in this barangay.\n\nThis certification is issued upon request for {{purpose_detail}}.\n\nThis certification is valid only for the purpose stated above.",
                    default => "This is to certify that {{name}}, {{age}} years old, {{civil_status}}, of {{nationality}} nationality, residing at {{address}}, has applied for a barangay clearance for {{purpose}}. This draft certificate requires verification and approval by authorized barangay personnel.",
                };
                $type->template()->firstOrCreate([], [
                    'title' => strtoupper($type->name),
                    'body'=>$body,
                    'footer'=>'Valid only when duly signed, dated, and released by the issuing barangay. Verify all contents before official issuance.',
                ]);
            }
        }
    }
}

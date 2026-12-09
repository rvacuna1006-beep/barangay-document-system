@extends('layouts.public')
@section('title','Request '.$documentRequest->reference)
@section('content')
<div class="narrow"><div class="page-heading"><span class="eyebrow">APPLICATION STATUS</span><h1>{{ session('submitted') ? 'Application received!':'Your document request' }}</h1><p>Your request is securely recorded. Processing is subject to staff verification.</p></div>
@if(session('correction_submitted'))<div class="notice notice-success" role="status">Your corrected information was submitted. The application has returned to the staff review queue.</div>@endif
@if(session('submitted'))<div class="notice notice-success">Your submission was successful. Save the reference, tracking code and private URL below before closing this page.</div>@endif
<div class="card application-card"><div class="status-summary"><div><span class="eyebrow">REFERENCE NUMBER</span><h2 class="mono">{{ $documentRequest->reference }}</h2></div><span class="status-pill status-{{ $documentRequest->status }}">{{ $documentRequest->statusLabel() }}</span></div>
<div class="detail-grid"><div><small>Revisions submitted</small><strong>{{ $documentRequest->revision_count }}</strong></div><div><small>Document type</small><strong>{{ $documentRequest->type->name }}</strong></div><div><small>Submitted on</small><strong>{{ $documentRequest->created_at->format('M j, Y · g:i A') }}</strong></div></div>
@if($documentRequest->status === 'needs_correction')<div class="notice notice-warn">The barangay requested updated information. @if($correctionNote)<p><strong>Staff instruction:</strong> {{ $correctionNote }}</p>@endif <a class="btn btn-primary" href="{{ route('public.correction.form', ['reference'=>$documentRequest->reference,'token'=>$token]) }}">Correct my application →</a></div>@elseif($documentRequest->status === 'rejected')<div class="notice notice-warn">Your request was not approved. Contact the barangay hall and quote your reference for further assistance.</div>@elseif($documentRequest->status === 'voided')<div class="notice notice-warn">This request was voided by the barangay and is no longer being processed. Contact the barangay hall and quote your reference for assistance.</div>@elseif(in_array($documentRequest->status,['ready_for_release','released']))<div class="notice notice-success">{{ $documentRequest->status === 'released' ? 'This request has been recorded as released.' : 'Your document is ready for release, subject to the barangay claiming procedure.' }}</div>@endif
<hr class="section-divider"><h3>Private tracking credentials</h3><p class="muted">Keep these private. Anyone with this link or code can view the request status.</p><div class="copy-field"><code class="mono">{{ $token }}</code></div><label class="form-full">Private tracking URL<input aria-label="Private tracking URL" readonly id="tracking-url" value="{{ route('public.status',['reference'=>$documentRequest->reference,'token'=>$token], false) }}" onclick="this.select()"></label><button class="btn btn-outline" type="button" id="copy-tracking-link" aria-live="polite">Copy tracking link</button>
</div></div>
<script>
(() => {
  const field = document.getElementById('tracking-url');
  const button = document.getElementById('copy-tracking-link');
  if (!field) return;
  field.value = new URL(field.value, window.location.origin).href;
  button?.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(field.value); button.textContent = 'Copied!'; }
    catch { field.select(); button.textContent = 'Select the URL to copy'; }
  });
})();
</script>
@endsection

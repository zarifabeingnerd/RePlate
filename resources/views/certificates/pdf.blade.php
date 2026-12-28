{{-- Rendered by DomPDF: inline CSS only, no external assets. --}}
<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 0; }
    body { font-family: DejaVu Sans, sans-serif; margin: 0; color: #1d2b1f; }
    .frame { margin: 28px; border: 6px solid #41704b; padding: 40px 56px; height: 470px; background: #fff5ea; }
    .brand { color: #41704b; font-size: 30px; font-weight: bold; }
    h1 { font-size: 34px; margin: 18px 0 6px; color: #41704b; }
    .name { font-size: 26px; font-weight: bold; margin: 18px 0 4px; }
    table { width: 100%; margin-top: 28px; border-collapse: collapse; }
    td { text-align: center; padding: 12px; background: #e3ecdf; border: 4px solid #fff5ea; }
    .num { font-size: 26px; font-weight: bold; color: #41704b; }
    .foot { margin-top: 26px; font-size: 11px; color: #555; }
</style></head><body>
<div class="frame">
    <div class="brand">RePlate</div>
    <h1>Certificate of Food Rescue Impact</h1>
    <div>This certifies that</div>
    <div class="name">{{ $certificate->user->displayName() }}</div>
    <div>donated surplus food through RePlate between {{ $certificate->period_start->format('F j, Y') }} and {{ $certificate->period_end->format('F j, Y') }}.</div>
    <table><tr>
        <td><div class="num">{{ number_format($certificate->meals_saved) }}</div>meals saved</td>
        <td><div class="num">{{ number_format($certificate->weight_kg, 1) }} kg</div>food rescued</td>
        <td><div class="num">{{ number_format($certificate->co2_kg, 1) }} kg</div>CO₂e avoided</td>
        <td><div class="num">{{ $certificate->donations_count }}</div>completed donations</td>
    </tr></table>
    <div class="foot">Certificate {{ $certificate->code }} · issued {{ $certificate->created_at->format('F j, Y') }} · verify at {{ route('certificates.verify', $certificate->code) }}<br>
    Figures are calculated from verified (QR/OTP-confirmed) handovers. CO₂e uses per-category emission factors.</div>
</div>
</body></html>

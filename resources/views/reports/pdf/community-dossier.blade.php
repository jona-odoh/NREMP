<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Community Electrification Dossier â€” {{ $community->name }}</title>
    <style>
        @page { margin: 22mm 16mm 20mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #0B1F2A; line-height: 1.45; }
        .header { background-color: #0B1F2A; color: #FFFFFF; padding: 16px 20px; border-bottom: 4px solid #F5A623; margin-bottom: 18px; }
        .header .kicker { font-size: 8pt; text-transform: uppercase; letter-spacing: 1px; color: #FFC93C; margin-bottom: 4px; }
        .header h1 { margin: 0 0 4px 0; font-size: 18pt; }
        .header .sub { font-size: 9pt; color: #D6F0E6; }
        .section { margin-bottom: 16px; }
        .section h2 { font-size: 12pt; color: #0E4A3A; border-bottom: 1.5px solid #E5E0D5; padding-bottom: 4px; margin: 0 0 8px 0; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .grid td { width: 25%; padding: 8px 10px; border: 1px solid #E5E0D5; background-color: #F7F5F0; vertical-align: top; }
        .grid .label { font-size: 7.5pt; text-transform: uppercase; color: #64748B; display: block; }
        .grid .val { font-size: 12pt; font-weight: bold; color: #0B1F2A; margin-top: 2px; display: block; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9pt; }
        table.data th { background-color: #EFFAF5; color: #0E4A3A; text-align: left; padding: 6px 8px; border: 1px solid #E5E0D5; }
        table.data td { padding: 6px 8px; border: 1px solid #E5E0D5; }
        .right { text-align: right; }
        .badge { display: inline-block; padding: 2px 8px; font-size: 8pt; font-weight: bold; border-radius: 3px; }
        .badge-critical { background: #E63946; color: #FFFFFF; }
        .badge-high { background: #F5A623; color: #0B1F2A; }
        .badge-moderate { background: #FFC93C; color: #0B1F2A; }
        .badge-low { background: #2ECC71; color: #FFFFFF; }
        .box { background: #F7F5F0; border-left: 3px solid #0E4A3A; padding: 8px 12px; margin-top: 6px; font-size: 9pt; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 8pt; color: #64748B; border-top: 1px solid #E5E0D5; padding-top: 4px; }
        .footer-right { float: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="kicker">Rural Electrification Decision Support System â€” Community Electrification Dossier</div>
        <h1>{{ $community->name }}</h1>
        <div class="sub">
            {{ $community->state->name ?? 'N/A' }} &gt; {{ $community->lga->name ?? 'N/A' }} &gt; {{ $community->ward->name ?? 'N/A' }}
            &nbsp;|&nbsp; Coordinates: {{ $community->latitude ?? 'N/A' }}, {{ $community->longitude ?? 'N/A' }}
        </div>
    </div>

    <div class="section">
        <h2>1. Community Profile &amp; Power Situation</h2>
        <table class="grid">
            <tr>
                <td><span class="label">Households</span><span class="val">{{ number_format($assessment->households ?? $community->estimated_households ?? 0) }}</span></td>
                <td><span class="label">Settlement Type</span><span class="val">{{ ucfirst($community->settlement_type->value) }}</span></td>
                <td><span class="label">FRD Need Level</span><span class="val">{{ $assessment ? strtoupper($assessment->frd_level->value) : 'UNASSESSED' }}</span></td>
                <td><span class="label">FRD Score</span><span class="val">{{ $assessment ? number_format((float) $assessment->frd_score, 1).'/100' : 'N/A' }}</span></td>
            </tr>
        </table>
        @if($latestVisit)
            <div class="box">
                <strong>Latest Verified Field Visit ({{ $latestVisit->visit_date?->format('Y-m-d') }}):</strong>
                Grid nearby: {{ $latestVisit->has_grid_nearby ? 'Yes ('.($latestVisit->grid_distance_km ?? 'N/A').' km)' : 'No' }} &middot;
                Terrain: {{ ucfirst($latestVisit->terrain->value ?? 'N/A') }} &middot;
                Security: {{ ucfirst($latestVisit->security_status->value ?? 'N/A') }} &middot;
                Access Road: {{ ucfirst($latestVisit->access_road->value ?? 'N/A') }}
            </div>
        @endif
    </div>

    @if($assessment)
        <div class="section">
            <h2>2. Energy Needs Assessment</h2>
            <table class="grid">
                <tr>
                    <td><span class="label">Total Demand</span><span class="val">{{ number_format((float) $assessment->total_demand_kw, 2) }} kW</span></td>
                    <td><span class="label">Daily Energy</span><span class="val">{{ number_format((float) $assessment->daily_energy_kwh, 1) }} kWh</span></td>
                    <td><span class="label">Annual Energy</span><span class="val">{{ number_format((float) $assessment->yearly_energy_kwh, 0) }} kWh</span></td>
                    <td><span class="label">Solar PSH Used</span><span class="val">{{ number_format((float) $assessment->solar_psh_used, 2) }} h/day</span></td>
                </tr>
            </table>
            @if($assessment->frd_reason)
                <div class="box"><strong>FRD Rationale:</strong> {{ $assessment->frd_reason }}</div>
            @endif
        </div>
    @endif

    @if($recommendation)
        <div class="section">
            <h2>3. Electrification Recommendation</h2>
            <table class="grid">
                <tr>
                    <td><span class="label">Recommended Solution</span><span class="val">{{ $recommendation->solution_type->label() }}</span></td>
                    <td><span class="label">System Size</span><span class="val">{{ $recommendation->system_size_kw ? number_format((float) $recommendation->system_size_kw, 1).' kW' : 'Per-HH SHS' }}</span></td>
                    <td><span class="label">Battery Storage</span><span class="val">{{ $recommendation->battery_capacity_kwh ? number_format((float) $recommendation->battery_capacity_kwh, 1).' kWh' : 'Per-HH' }}</span></td>
                    <td><span class="label">Feasibility / Confidence</span><span class="val">{{ number_format((float) $recommendation->feasibility_score, 0) }}% / {{ number_format((float) $recommendation->confidence_score, 0) }}%</span></td>
                </tr>
            </table>
            <div class="box"><strong>Engineering Reasoning:</strong> {{ $recommendation->reasoning }}</div>
        </div>
    @endif

    @if($costEstimate)
        <div class="section">
            <h2>4. CAPEX Cost Estimate ({{ $costEstimate->price_year_used }} {{ $costEstimate->currency }})</h2>
            <table class="data">
                <thead>
                    <tr>
                        <th>Component</th>
                        <th>Unit</th>
                        <th class="right">Quantity</th>
                        <th class="right">Unit Price (NGN)</th>
                        <th class="right">Line Total (NGN)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($costEstimate->line_items ?? [] as $item)
                        <tr>
                            <td>{{ ucwords(str_replace('_', ' ', (string) ($item['component'] ?? ''))) }}</td>
                            <td>{{ $item['unit'] ?? '' }}</td>
                            <td class="right">{{ number_format((float) ($item['quantity'] ?? 0), 2) }}</td>
                            <td class="right">{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
                            <td class="right">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="4" class="right"><strong>Subtotal</strong></td>
                        <td class="right"><strong>{{ number_format((float) $costEstimate->subtotal, 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="right">Contingency (5%)</td>
                        <td class="right">{{ number_format((float) $costEstimate->contingency_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="right"><strong>Grand Total (NGN)</strong></td>
                        <td class="right"><strong>{{ number_format((float) $costEstimate->grand_total, 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

    @if($latestEntry)
        <div class="section">
            <h2>5. Prioritisation Standing</h2>
            <table class="grid">
                <tr>
                    <td><span class="label">Priority Rank</span><span class="val">#{{ $latestEntry->rank }}</span></td>
                    <td><span class="label">Total Priority Score</span><span class="val">{{ number_format((float) $latestEntry->total_score, 2) }}/100</span></td>
                    <td><span class="label">Cost per Household</span><span class="val">NGN {{ number_format((float) $latestEntry->cost_per_household, 0) }}</span></td>
                    <td><span class="label">Estimated Beneficiaries</span><span class="val">{{ number_format($latestEntry->beneficiaries) }}</span></td>
                </tr>
            </table>
        </div>
    @endif

    <div class="footer">
        <span>Generated by Rural Electrification Decision Support System &middot; {{ $tenantName }} &middot; {{ $generatedAt }}</span>
        <span class="footer-right">Official Planning Dossier â€” No personal contact data included</span>
    </div>
</body>
</html>

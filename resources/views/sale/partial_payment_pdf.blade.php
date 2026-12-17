
@php
    // ================= বাংলা কনভার্টার হেল্পার =================
    $bn = function ($num, $decimals = 2) {
        $num = is_numeric($num) ? (float) $num : 0;
        $formatted = number_format($num, $decimals);

        $en = ['0','1','2','3','4','5','6','7','8','9','.',','];
        $bnChars = ['০','১','২','৩','৪','৫','৬','৭','৮','৯','.','،'];

        return str_replace($en, $bnChars, $formatted);
    };

    $bnPhone = function ($num) {
        if (empty($num)) {
            return '';
        }

        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $bnChars = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];

        return str_replace($en, $bnChars, (string) $num);
    };

    $bnDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        $formatted = \Carbon\Carbon::parse($date)->format('d-m-Y');

        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $bnChars = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];

        return str_replace($en, $bnChars, $formatted);
    };

    $bnInv = function ($invoice) {
        if (empty($invoice)) {
            return '';
        }

        $invoice = str_replace(
            ['INV-', 'inv-', 'Inv-'],
            '',
            $invoice
        );

        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $bnChars = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];

        return str_replace($en, $bnChars, (string) $invoice);
    };

    // ================= ইউনিট ম্যাপ =================
    $unitMap = [
        'PC' => 'টি',
        'PCS' => 'টি',
        'SET' => 'সেট',
        'KG' => 'কেজি',
        'KGS' => 'কেজি',
        'BOX' => 'বক্স',
        'DGN' => 'ডজন',
        'JOR' => 'জোড়া',
        'GUR' => 'গুরুস',
        'DRM' => 'ড্রাম',
        'DRAM' => 'ড্রাম',
        'PAC' => 'প্যাকেট',
    ];

    $bnUnit = function ($unit) use ($unitMap) {
        if (empty($unit)) {
            return '';
        }

        $key = strtoupper(trim($unit));

        return $unitMap[$key] ?? $unit;
    };

    // ================= নিরাপদ ডেটা =================
    $oldProducts = collect($oldProducts ?? []);
    $lastSalesData = collect($lastSalesData ?? []);
    $saleDetails = collect($sale->details ?? []);

    $previousDue = (float) ($previousDue ?? 0);
    $currentDue = (float) ($currentDue ?? 0);
    $netTotal = (float) ($netTotal ?? 0);
    $totalPaid = (float) ($totalPaid ?? 0);

    // বর্তমান চালান ও পূর্ববর্তী বাকি মিলিয়ে সর্বমোট বাকি
    $grandDue = $previousDue + $currentDue;

    // ================= সর্বশেষ ১০টি বিক্রয়ের মোট হিসাব =================
    $totalSaleAmount = $lastSalesData->sum(function ($row) {
        return (float) ($row['total'] ?? 0);
    });

    $totalSalePaid = $lastSalesData->sum(function ($row) {
        return (float) ($row['paid'] ?? 0);
    });

    $totalSaleDue = $lastSalesData->sum(function ($row) {
        return (float) ($row['due'] ?? 0);
    });

    $sl = 1;
    $productTotal = 0;
@endphp

<div style="width:100%; font-family:solaimanlipi;">

    <!-- ================= হেডার শুরু ================= -->
    <table style="width:100%; border-collapse:collapse; margin-bottom:10px; border-bottom:2px solid #000; padding-bottom:10px;">
        <tr>
            <td style="width:20%; vertical-align:middle; text-align:left; border:none;">
                <img src="{{ public_path('images/logo.png') }}"
                     alt="NTC Logo"
                     style="height:60px; width:auto;">
            </td>

            <td style="width:80%; vertical-align:middle; text-align:center; border:none; line-height:1.4;">
                <div style="font-size:20px; font-weight:bold; color:#000;">
                    নাফিস ট্রেড কর্পোরেশন
                </div>

                <div style="font-size:13px; color:#333;">
                    কালিবাড়ী রোড, মনিরামপুর, শাহজাদপুর, সিরাজগঞ্জ
                </div>

                <div style="font-size:13px; color:#333;">
                    মোবাইল: ০১৭১২৪০৭০৪২, ০১৫৫১৮০৬১০২ |
                    ইমেইল: nahidtn@gmail.com
                </div>
            </td>
        </tr>
    </table>
    <!-- ================= হেডার শেষ ================= -->

    <h3 style="text-align:center; margin:4px 0; font-size:18px; font-weight:bold; line-height:1.2;">
        আংশিক পেমেন্ট / লেজার বিবরণী
    </h3>

    <!-- ================= ক্রেতার তথ্য ================= -->
    <table style="width:100%; border-collapse:collapse; margin:4px 0; border:none;">
        <tr>
            <td style="border:none; padding:1px 0; width:60%; font-size:14px; line-height:1.25;">
                <strong>চালান নম্বর:</strong>
                {{ $bnInv($sale->invoice_no ?? '') }}
            </td>

            <td style="border:none; padding:1px 0; width:40%; font-size:14px; line-height:1.25;">
                <strong>তারিখ:</strong>
                {{ $bnDate($sale->sale_date ?? null) }}
            </td>
        </tr>

        <tr>
            <td style="border:none; padding:1px 0; width:60%; font-size:14px; line-height:1.25;">
                <strong>ক্রেতা:</strong>
                {{ $sale->customer->customer_name ?? 'N/A' }}
            </td>

            <td style="border:none; padding:1px 0; width:40%; font-size:14px; line-height:1.25;">
                <strong>মোবাইল:</strong>
                {{ $bnPhone($sale->customer->mobile ?? '') }}
            </td>
        </tr>

        <tr>
            <td colspan="2" style="border:none; padding:1px 0; font-size:14px; line-height:1.25;">
                <strong>ঠিকানা:</strong>
                {{ $sale->customer->address ?? 'N/A' }}
            </td>
        </tr>
    </table>

    <!-- ================= বর্তমান চালানের পণ্য ================= -->
    <h4 style="margin:8px 0 4px 0; font-size:15px; font-weight:bold; line-height:1.2;">
        <u>বর্তমান চালানের পণ্যসমূহঃ</u>
    </h4>

    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="background-color:#f0f0f0;">
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">ক্রমিক</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">পণ্যের নাম</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">পরিমাণ</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">একক</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">দর</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">মোট</th>
            </tr>
        </thead>

        <tbody>
            @forelse($saleDetails as $item)
                @php
                    $line = (float) ($item->qty ?? 0)
                        * (float) ($item->price ?? 0);

                    $productTotal += $line;
                @endphp

                <tr>
                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bn($sl++, 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; font-size:14px;">
                        {{ $item->product->product_name ?? 'N/A' }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($item->qty ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bnUnit($item->unit ?? 'PC') }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($item->price ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($line) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="border:1px solid #999; padding:5px; text-align:center;">
                        কোনো পণ্যের তথ্য পাওয়া যায়নি।
                    </td>
                </tr>
            @endforelse

            @foreach($oldProducts as $item)
                @php
                    $productTotal += (float) ($item->total ?? 0);
                @endphp

                <tr>
                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bn($sl++, 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; font-size:14px;">
                        {{ $item->product_name ?? 'N/A' }} (পুরাতন)
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($item->qty ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        -
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($item->price ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        (-) {{ $bn($item->total ?? 0) }}
                    </td>
                </tr>
            @endforeach

            <tr style="font-weight:bold; background-color:#e9ecef;">
                <td colspan="5" style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    সর্বমোট:
                </td>

                <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    {{ $bn($productTotal) }}
                </td>
            </tr>
        </tbody>
    </table>

    <!-- ================= পেমেন্টের সারসংক্ষেপ ================= -->
    {{-- <h4 style="margin:8px 0 4px 0; font-size:15px; font-weight:bold; line-height:1.2;">
        <u>পেমেন্টের সারসংক্ষেপঃ</u>
    </h4> --}}

    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                বর্তমান চালানের মোট
            </td>

            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                {{ $bn($netTotal) }}
            </td>
        </tr>

        <tr>
            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                পরিশোধিত (চালান নং: {{ $bnInv($sale->invoice_no ?? '') }})
            </td>

            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                {{ $bn($totalPaid) }}
            </td>
        </tr>

        <tr>
            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                বর্তমান বাকি
            </td>

            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                {{ $bn($currentDue) }}
            </td>
        </tr>

        <tr>
            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                পূর্ববর্তী বাকি
            </td>

            <td style="text-align:right; padding:2px 5px; font-size:14px;">
                {{ $bn($previousDue) }}
            </td>
        </tr>

        <tr style="font-weight:bold; background-color:#f0f0f0;">
            <td style="text-align:right; padding:2px 5px; font-size:14px; color:#ee0707;">
                সর্বমোট বাকি
            </td>

            <td style="text-align:right; padding:2px 5px; font-size:14px; color:#ee0707;">
                {{ $bn($grandDue) }}
            </td>
        </tr>
    </table>
<hr style="margin:8px 0; border:none; border-top:1px dashed #999;">
    <!-- ================= সর্বশেষ ১০টি বিক্রয় ================= -->
    <h4 style="margin:8px 0 4px 0; font-size:15px; font-weight:bold; line-height:1.2;">
        <u>সর্বশেষ ১০টি বিক্রয়ঃ</u>
    </h4>

    @php
        $sl = 1;
    @endphp

    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="background-color:#f0f0f0;">
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">ক্রমিক</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">চালান</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">তারিখ</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">মোট</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">পরিশোধিত</th>
                <th style="border:1px solid #999; padding:2px 5px; font-size:14px;">বাকি</th>
            </tr>
        </thead>

        <tbody>
            @forelse($lastSalesData as $row)
                <tr @if(!empty($row['is_current'])) style="background-color:#fff3cd;" @endif>
                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bn($sl++, 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bnInv($row['invoice'] ?? '') }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:center; font-size:14px;">
                        {{ $bnDate($row['date'] ?? null) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($row['total'] ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($row['paid'] ?? 0) }}
                    </td>

                    <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                        {{ $bn($row['due'] ?? 0) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="border:1px solid #999; padding:5px; text-align:center;">
                        কোনো বিক্রয়ের তথ্য পাওয়া যায়নি।
                    </td>
                </tr>
            @endforelse

            <!-- সর্বশেষ ১০টি বিক্রয়ের যোগফল -->
            {{-- <tr style="font-weight:bold; background-color:#e9ecef;">
                <td colspan="3" style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    সর্বমোট:
                </td>

                <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    {{ $bn($totalSaleAmount) }}
                </td>

                <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    {{ $bn($totalSalePaid) }}
                </td>

                <td style="border:1px solid #999; padding:2px 5px; text-align:right; font-size:14px;">
                    {{ $bn($totalSaleDue) }}
                </td>
            </tr> --}}
        </tbody>
    </table>

</div>

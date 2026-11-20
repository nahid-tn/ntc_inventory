<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">লাভ-ক্ষতির রিপোর্ট</h2>
    </x-slot>

    <div class="container">
        <form action="{{ route('reports.profit_loss') }}" method="GET" class="row g-2 align-items-end mb-4">
            <div class="col-md-3"><label class="form-label">শুরুর তারিখ</label><input type="date" name="start_date" class="form-control" value="{{ $startDate->format('Y-m-d') }}"></div>
            <div class="col-md-3"><label class="form-label">শেষ তারিখ</label><input type="date" name="end_date" class="form-control" value="{{ $endDate->format('Y-m-d') }}"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">রিপোর্ট দেখুন</button></div>
            <div class="col-md-2"><a class="btn btn-danger w-100" href="{{ route('reports.profit_loss_pdf', request()->query()) }}">PDF ডাউনলোড</a></div>
        </form>

        <div class="card mb-4">
            <div class="card-body">
            <h5>সময়কাল: {{ $startDate->format('d-m-Y') }} থেকে {{ $endDate->format('d-m-Y') }}</h5>
            <div class="row g-3 mt-1">
                <div class="col-md-3"><strong>মোট বিক্রয় (ডিসকাউন্টের পর)</strong><div>{{ number_format($totalSale,2) }} টাকা</div></div>
                <div class="col-md-3"><strong>বিক্রিত পণ্যের Cost</strong><div>{{ number_format($totalCost,2) }} টাকা</div></div>
                <div class="col-md-3"><strong>Gross Profit/Loss</strong><div class="{{ $grossProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($grossProfit,2) }} টাকা</div></div>
                <div class="col-md-3"><strong>Net Profit/Loss</strong><div class="fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($netProfit,2) }} টাকা</div></div>
            </div>
            <hr>
            <div>মোট ডিসকাউন্ট: {{ number_format($totalDiscount,2) }} টাকা | অন্যান্য খরচ: {{ number_format($expenses,2) }} টাকা</div>
            <div>এই সময়ের Purchase Transport: {{ number_format($transport,2) }} টাকা <small class="text-muted">(পণ্যের landed cost-এ অন্তর্ভুক্ত; এখানে দ্বিতীয়বার বাদ হয়নি)</small></div>
        </div></div>

        <div class="card mb-4"><div class="card-header fw-bold">নতুন পণ্যের বিক্রয় ও লাভ-ক্ষতি</div><div class="table-responsive"><table class="table table-bordered table-striped mb-0">
            <thead><tr><th>পণ্যের নাম</th><th>বিক্রিত পরিমাণ</th><th>গড় Landed Cost</th><th>মোট Cost</th><th>গড় বিক্রয়মূল্য</th><th>Net Sales</th><th>লাভ/ক্ষতি</th></tr></thead>
            <tbody>
            @forelse($newProducts as $p)
                <tr><td>{{ $p->product_name }}</td><td class="text-end">{{ number_format($p->total_qty,2) }}</td><td class="text-end">{{ number_format($p->purchase_price,2) }}</td><td class="text-end">{{ number_format($p->total_cost,2) }}</td><td class="text-end">{{ number_format($p->sale_price,2) }}</td><td class="text-end">{{ number_format($p->total_sale,2) }}</td><td class="text-end {{ $p->profit_loss >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($p->profit_loss,2) }}</td></tr>
            @empty<tr><td colspan="7" class="text-center">কোনো তথ্য নেই</td></tr>@endforelse
            </tbody><tfoot><tr class="fw-bold"><td>মোট</td><td class="text-end">{{ number_format($newProducts->sum('total_qty'),2) }}</td><td></td><td class="text-end">{{ number_format($newProducts->sum('total_cost'),2) }}</td><td></td><td class="text-end">{{ number_format($newProducts->sum('total_sale'),2) }}</td><td class="text-end">{{ number_format($newProducts->sum('profit_loss'),2) }}</td></tr></tfoot>
        </table></div></div>

        <div class="card mb-4"><div class="card-header fw-bold">পুরাতন পণ্যের বিক্রয় ও লাভ-ক্ষতি</div><div class="table-responsive"><table class="table table-bordered table-striped mb-0">
            <thead><tr><th>পণ্যের নাম</th><th>পরিমাণ</th><th>গড় ক্রয়মূল্য</th><th>মোট Cost</th><th>গড় বিক্রয়মূল্য</th><th>মোট বিক্রয়</th><th>লাভ/ক্ষতি</th></tr></thead>
            <tbody>@forelse($oldProducts as $p)<tr><td>{{ $p->product_name }}</td><td class="text-end">{{ number_format($p->total_qty,2) }}</td><td class="text-end">{{ number_format($p->purchase_price,2) }}</td><td class="text-end">{{ number_format($p->total_cost,2) }}</td><td class="text-end">{{ number_format($p->sale_price,2) }}</td><td class="text-end">{{ number_format($p->total_sale,2) }}</td><td class="text-end {{ $p->profit_loss >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($p->profit_loss,2) }}</td></tr>@empty<tr><td colspan="7" class="text-center">কোনো তথ্য নেই</td></tr>@endforelse</tbody>
            <tfoot><tr class="fw-bold"><td>মোট</td><td class="text-end">{{ number_format($oldProducts->sum('total_qty'),2) }}</td><td></td><td class="text-end">{{ number_format($oldProducts->sum('total_cost'),2) }}</td><td></td><td class="text-end">{{ number_format($oldProducts->sum('total_sale'),2) }}</td><td class="text-end">{{ number_format($oldProducts->sum('profit_loss'),2) }}</td></tr></tfoot>
        </table>
    </div>
</div>

        <div class="card"><div class="card-header fw-bold">চূড়ান্ত হিসাব</div><div class="card-body">
            <div class="d-flex justify-content-between"><span>মোট বিক্রয়</span><strong>{{ number_format($totalSale,2) }}</strong></div>
            <div class="d-flex justify-content-between"><span>বিক্রিত পণ্যের Landed Cost (পরিবহনসহ)</span><strong>{{ number_format($totalCost,2) }}</strong></div>
            <div class="d-flex justify-content-between"><span>Gross Profit/Loss</span><strong>{{ number_format($grossProfit,2) }}</strong></div>
            <div class="d-flex justify-content-between"><span>অন্যান্য খরচ</span><strong>{{ number_format($expenses,2) }}</strong></div>
                <hr>
                    <div class="d-flex justify-content-between fs-5"><strong>Net Profit/Loss</strong><strong class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($netProfit,2) }} টাকা</strong></div>
            </div>
    </div>
    </div>
</x-app-layout>

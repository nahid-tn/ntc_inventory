<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Sales Product Replacement</h2></x-slot>
<div class="py-8"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="bg-white dark:bg-gray-800 p-6 shadow-sm sm:rounded-lg">
<form method="POST" action="{{ route('replacement.store') }}">@csrf
<div class="row">
<div class="col-md-6 mb-3"><label>Sales Invoice *</label><input id="sale_search" class="form-control" autocomplete="off" placeholder="Invoice number / customer"><input type="hidden" name="sale_id" id="sale_id" value="{{ old('sale_id') }}"><small id="sale_info"></small></div>
<div class="col-md-6 mb-3"><label>Original Sales Item *</label><select id="sale_detail_id" name="sale_detail_id" class="form-control" required><option value="">Select invoice first</option></select><small id="old_info"></small></div>
<div class="col-md-6 mb-3"><label>New Product *</label><input id="new_product_search" class="form-control" autocomplete="off" placeholder="Search product"><input type="hidden" name="new_product_id" id="new_product_id" required><small id="new_info"></small></div>
<div class="col-md-2 mb-3"><label>Quantity *</label><input type="number" step="0.01" min="0.01" name="qty" id="qty" class="form-control" value="1" required></div>
<div class="col-md-2 mb-3"><label>Unit</label><input name="unit" id="unit" class="form-control"></div>
<div class="col-md-2 mb-3"><label>New Unit Price *</label><input type="number" step="0.01" min="0" name="price" id="price" class="form-control" value="0" required></div>
</div>
<hr>
<div class="row">
<div class="col-md-3 mb-3"><label>Old Product Total</label><input id="old_total" class="form-control" readonly></div>
<div class="col-md-3 mb-3"><label>New Product Total</label><input id="new_total" class="form-control" readonly></div>
<div class="col-md-3 mb-3"><label>Price Difference (+/-)</label><input id="price_difference" class="form-control" readonly></div>
<div class="col-md-3 mb-3"><label>Service Fee *</label><input type="number" step="0.01" min="0" name="replaceMent_fee" id="replaceMent_fee" class="form-control" value="0" required></div>
<div class="col-md-3 mb-3"><label>Net Adjustment (+/-)</label><input id="adjustment_total" class="form-control" readonly></div>
<div class="col-md-3 mb-3"><label>Received Amount</label><input type="number" step="0.01" min="0" name="received_replacement_fee" id="received_replacement_fee" class="form-control" value="0"></div>
<div class="col-md-3 mb-3"><label>Due Amount</label><input id="due_amount" class="form-control" readonly></div>
<div class="col-md-3 mb-3"><label>Customer Credit (if negative)</label><input id="customer_credit" class="form-control" readonly></div>
<div class="col-md-4 mb-3"><label>Replacement Date *</label><input type="date" name="replaceMent_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
<div class="col-md-4 mb-3"><label>Body Date</label><input type="date" name="body_date" class="form-control"></div>
<div class="col-md-4 mb-3"><label>Due Date</label><input type="date" name="due_date" class="form-control"></div>
</div>
<div class="alert alert-info">মূল Sales Invoice অপরিবর্তিত থাকবে। মূল্য পার্থক্য ও Service Fee আলাদা দেখানো হবে; দুটির যোগফল Linked Adjustment হবে।</div>
<button class="btn btn-primary" type="submit">Save Linked Replacement</button>
<a href="{{ route('replacement.index') }}" class="btn btn-secondary">Cancel</a>
</form></div></div></div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script><script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script><link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<script>
$(function(){
 let oldPrice=0, oldAvailable=0, oldUnit='';
 $('#sale_search').autocomplete({minLength:1,source:function(req,res){$.getJSON('{{ url('/replacement/product-autocomplete') }}',{term:req.term},res);},select:function(e,ui){$('#sale_id').val(ui.item.id);$('#sale_search').val(ui.item.value);$('#sale_info').text(ui.item.label);loadItems(ui.item.id);return false;}});
 function loadItems(id){$('#sale_detail_id').html('<option value="">Loading...</option>');$.getJSON('/replacement/old-products/'+id,function(rows){let html='<option value="">Select original sold item</option>';rows.forEach(x=>{html+=`<option value="${x.sale_detail_id}" data-product="${x.id}" data-name="${x.name}" data-price="${x.price}" data-qty="${x.available_qty}" data-unit="${x.unit}">${x.name} | Remaining qty: ${x.available_qty} | Original price: ${x.price}</option>`;});$('#sale_detail_id').html(html);});}
 $('#sale_detail_id').on('change',function(){let o=$(this).find(':selected');oldPrice=parseFloat(o.data('price'))||0;oldAvailable=parseFloat(o.data('qty'))||0;oldUnit=o.data('unit')||'';$('#qty').attr('max',oldAvailable).val(Math.min(parseFloat($('#qty').val())||1,oldAvailable));$('#unit').val(oldUnit);$('#old_info').text((o.data('name')||'')+' | Original unit price: '+oldPrice+' | Available qty: '+oldAvailable);calc();});
 $('#new_product_search').autocomplete({minLength:1,source:'/product-autocomplete',select:function(e,ui){$('#new_product_id').val(ui.item.id);$('#new_info').text('Stock: '+ui.item.stock+' | Sale price: '+ui.item.selling_price);$('#new_product_search').val(ui.item.value);$('#price').val(ui.item.selling_price || 0);calc();return false;}});
 function calc(){let q=parseFloat($('#qty').val())||0, np=parseFloat($('#price').val())||0, fee=parseFloat($('#replaceMent_fee').val())||0, received=parseFloat($('#received_replacement_fee').val())||0;let ot=oldPrice*q, nt=np*q, diff=nt-ot, adj=diff+fee;$('#old_total').val(ot.toFixed(2));$('#new_total').val(nt.toFixed(2));$('#price_difference').val(diff.toFixed(2));$('#adjustment_total').val(adj.toFixed(2));$('#due_amount').val(Math.max(adj-received,0).toFixed(2));$('#customer_credit').val(Math.max(-adj,0).toFixed(2));}
 $('#qty,#price,#replaceMent_fee,#received_replacement_fee').on('input',calc);
 $('form').on('submit',function(e){if(!$('#sale_id').val()||!$('#sale_detail_id').val()||!$('#new_product_id').val()){e.preventDefault();alert('Invoice, Original Sales Item এবং New Product নির্বাচন করুন।');return;}if((parseFloat($('#qty').val())||0)>oldAvailable){e.preventDefault();alert('Replacement quantity available sold quantity-এর বেশি।');}});
});
</script>
</x-app-layout>

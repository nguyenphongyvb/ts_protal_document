<div class="profile_list_content">
    <div class="profile_list_content_header">
        <h2 class="profile_list_content_header_title actived">
            Quản lý đơn hàng
        </h2>
    </div>

    <div class="profile_list_content_body" id="profile_list_content_body">
        @foreach($transactions as $transaction)
        <div class="transaction_block">
            <div class="transaction_info">
                <div class="transaction_code">#{{$transaction->code}}</div>
                <div class="transaction_date">Ngày: {{date('d-m-Y', strtotime($transaction->created_at))}}</div>

                @if($transaction->states[0]->code == "1")
                <div class="transaction_state transaction_created">{{$transaction->states[0]->name}}</div>
                @elseif($transaction->states[0]->code == "2")
                <div class="transaction_state transaction_verified">{{$transaction->states[0]->name}}</div>
                @elseif($transaction->states[0]->code == "3")
                <div class="transaction_state transaction_delivering">{{$transaction->states[0]->name}}</div>
                @elseif($transaction->states[0]->code == "4")
                <div class="transaction_state transaction_finished">{{$transaction->states[0]->name}}</div>
                @elseif($transaction->states[0]->code == "9")
                <div class="transaction_state transaction_canceled">{{$transaction->states[0]->name}}</div>
                @endif

                <div class="transaction_receiver_name">Người nhận: {{$transaction->receiver_name}}</div>
                <div class="transaction_receiver_phone">Điện thoại: {{$transaction->receiver_phone}}</div>
                <div class="transaction_receiver_address">Đ/c: {{$transaction->destination_line_one}}, {{$transaction->destination_block}}, {{$transaction->destination_dictrict}}, {{$transaction->destination_city}}</div>

            </div>
            <div class="transaction_details">
                <div class ="transaction_item" >
                    <div class="transaction_item_name transaction_header">Tên</div>
                    <div class="transaction_item_qty transaction_header">S Lượng</div>
                    <div class="transaction_item_price transaction_header">Đ Giá</div>
                    <div class="transaction_item_amount transaction_header">T Tiền</div>
                </div>
                @foreach($transaction->details as $item)
                <div class ="transaction_item" >
                    <div class="transaction_item_name">{{$item->name}}</div>
                    <div class="transaction_item_qty">{{$item->qty}} {{$item->unit}}</div>
                    <div class="transaction_item_price">{{number_format($item->price,0,',','.')}}</div>
                    <div class="transaction_item_amount">{{number_format($item->price * $item->qty,0,',','.')}}</div>
                </div>
                @endforeach
                <div class ="transaction_item" >
                    <div class="transaction_ship_cost">Ship: {{number_format($transaction->ship_cost,0,',','.')}}</div>
                    <div class="transaction_total_bill">Tổng Tiền Hàng: {{number_format($transaction->ship_cost + $transaction->total_amount,0,',','.')}}</div>
                    <div class="transaction_ship_cost">Phương thức giao nhận: {{$transaction->deliveryUnit->name}} </div>
                    <div class="transaction_total_bill">Tổng giảm giá: {{number_format($transaction->order_discount,0,',','.')}}</div>
                    <div class="transaction_total_bill">Tổng tiền thanh toán: {{number_format(($transaction->ship_cost + $transaction->total_amount)-$transaction->order_discount,0,',','.')}}</div>
                </div>
            </div>
        </div>

        @endforeach
    </div>
</div>

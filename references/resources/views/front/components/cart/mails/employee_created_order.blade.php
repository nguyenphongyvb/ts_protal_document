<div style="font-family: sans-serif; position:relative;display:block;width:100%;max-width:600px;margin:0 auto;box-sizing: border-box;">
    <div style="display:block;background-color:#E7E8EA;padding:50px 10px;box-sizing: border-box;">
        <p style="font-size:22px;font-weight:700;display:block;margin-top:10px;margin-left:auto;margin-right:auto;text-align:center;">ĐƠN HÀNG MỚI</p>

        <p style="font-size:14px;margin: 30px 0 0;">
            Xin chào bạn!
        </p>

        <p style="font-size:12px;margin: 15px 0 0;">
            <b>{{mb_convert_case($user['last_name'] ." ". $user['first_name'],MB_CASE_TITLE,'UTF-8')}}</b> Vừa mới đặt đơn hàng mới trên trang {{request()->getSchemeAndHttpHost()}}
        </p>
        <p style="font-size:14px;margin: 15px 0 0;font-weight:700;text-transform:capitalize">Thông tin đơn hàng</p>
        <p><b>Mã đơn hàng:</b> {{$transaction->code}}</p>
        <p><b>Ngày đặt hàng:</b> {{date("d-m-Y", strtotime($transaction->created_at))}}</p>
        <p><b>Người nhận: </b>{{$transaction->receiver_name}}</p>
        <p><b>Số điện thoại: </b>{{$transaction->receiver_phone}}</p>
        <p><b>Địa chỉ: </b>{{$transaction->destination_line_one}}, {{$transaction->destination_block}}, {{$transaction->destination_dictrict}}, {{$transaction->destination_city}}</p>
        <p><b>Phương thức thanh toán: </b>{{$transaction->payment_method}}</p>
        <p><b>Phương thức giao nhận: </b>{{$transaction->deliveryUnit->name}}</p>


        <p style="font-size:12px;margin: 15px 0 0;font-weight:700;text-transform:capitalize">Chi tiết đơn hàng</p>
        <table border="1" style="border-collapse: collapse;">
            <tr>
                <th style="text-align:left">Tên hàng</th>
                <th style="text-align:center">Số lượng</th>
                <th style="text-align:center">Đơn vị</th>
                <th style="text-align:right">Đơn giá</th>
                <th style="text-align:right">Thành tiền</th>
            </tr>
            @foreach($transactionDetails as $item)
            <tr>
                <td style="text-align:left">{{$item->name}}</td>
                <td style="text-align:center">{{$item->qty}}</td>
                <td style="text-align:center">{{$item->unit}}</td>
                <td style="text-align:right">{{number_format($item->price,0,",",".")}}</td>
                <td style="text-align:right">{{number_format($item->price*$item->qty,0,",",".")}}</td>
            </tr>
            @endforeach
            <tr>
                <td colspan="3">Tiền hàng</td>
                <td colspan="2" style="text-align:right" >{{number_format($transaction->total_amount,0,",",".")}}</td>
            </tr>
            <tr>
                <td colspan="3">Chiết khấu</td>
                <td colspan="2" style="text-align:right" >{{number_format($transaction->order_discount + $transaction->orderDiscountCmt + $transaction->groupDiscount,0,",",".")}}</td>
            </tr>
            <tr>
                <td colspan="3">Tổng đã chiết khấu</td>
                <td colspan="2" style="text-align:right" >{{number_format($transaction->total_amount - ($transaction->order_discount + $transaction->orderDiscountCmt + $transaction->groupDiscount),0,",",".")}}</td>
            </tr>
            <tr>
                <td colspan="3">Phí giao</td>
                <td colspan="2" style="text-align:right" >{{number_format($transaction->ship_cost,0,",",".")}}</td>
            </tr>
            <tr>
                <td colspan="3">Tổng phí</td>
                <td colspan="2" style="text-align:right;font-weight:700" >{{number_format(($transaction->total_amount + $transaction->ship_cost) -($transaction->order_discount + $transaction->orderDiscountCmt + $transaction->groupDiscount) ,0,",",".")}}</td>
            </tr>
        </table>

    </div>

</div>

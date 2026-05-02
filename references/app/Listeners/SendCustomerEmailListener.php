<?php

namespace App\Listeners;

use App\Contracts\Discount\GroupDiscountServiceContract;
use App\Events\NewTransactionEvent;
use App\Models\ProductLv3Model;
use App\Models\ProductModel;
use App\Services\Discount\CartGroupDiscountService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Mail;


class SendCustomerEmailListener  implements ShouldQueue
{
    use InteractsWithQueue;
    private GroupDiscountServiceContract $groupdiscountservice;
    /**
     * Create the event listener.
     *
     * @return void
     */


    public function __construct()
    {
        $this->groupdiscountservice = new CartGroupDiscountService();
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\NewTransactionEvent  $event
     * @return void
     */
    public function handle(NewTransactionEvent $event)
    {
        $to_title = config('app.name') . ": Đơn hàng mới";
        $to_mail = $event->user->email;
        $orderDiscountCmt=0;
        $groupDiscount=0;
        foreach($event->transactionDetails as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }
        $event->transaction->orderDiscountCmt = $orderDiscountCmt;
        $event->transaction->groupDiscount = $groupDiscount;

        $to_name = $event->user->first_name . ' ' . $event->user->last_name;
        $data = array('user' =>  $event->user, 'transaction' => $event->transaction, 'transactionState' => $event->transactionState, 'transactionDetails' => $event->transactionDetails);
        Mail::send('front.components.cart.mails.customer_created_order', $data, function ($message) use ($to_mail, $to_title, $to_name) {
            $message->to($to_mail, $to_name)
                ->subject($to_title);
        });
        $this->release(10);
    }
}

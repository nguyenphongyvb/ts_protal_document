<?php

namespace App\Listeners;

use App\Contracts\Discount\GroupDiscountServiceContract;
use App\Events\NewTransactionEvent;
use App\Models\ProductLv3Model;
use App\Models\ProductModel;
use App\Models\User;
use App\Services\Discount\CartGroupDiscountService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Mail;


class SendSalerEmailListener  implements ShouldQueue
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
        $to_name = $event->user->first_name . ' ' . $event->user->last_name;
        $orderDiscountCmt=0;
        $groupDiscount=0;
        foreach($event->transactionDetails as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }
        $event->transaction->orderDiscountCmt = $orderDiscountCmt;
        $event->transaction->groupDiscount = $groupDiscount;

        $event->transaction->orderDiscountCmt = $orderDiscountCmt;
        $data = array('user' =>  $event->user, 'transaction' => $event->transaction, 'transactionState' => $event->transactionState, 'transactionDetails' => $event->transactionDetails);

        $permitUsers = User::unlockListuser(301);
        foreach ($permitUsers as $permitUser) {
            $mailList[] = $permitUser->email;
        }
        Mail::send('front.components.cart.mails.employee_created_order', $data, function ($message) use ($mailList, $to_title, $to_name) {
            $message->to($mailList, $to_name)
                ->subject($to_title);
        });

        $this->release(10);
    }
}

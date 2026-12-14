<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\TableSessionGuest;
use Illuminate\Validation\ValidationException;
use Iyzipay\Model\Address;
use Iyzipay\Model\BasketItem;
use Iyzipay\Model\BasketItemType;
use Iyzipay\Model\Buyer;
use Iyzipay\Model\CheckoutForm;
use Iyzipay\Model\CheckoutFormInitialize;
use Iyzipay\Model\Currency;
use Iyzipay\Model\Locale;
use Iyzipay\Model\PaymentGroup;
use Iyzipay\Options;
use Iyzipay\Request\CreateCheckoutFormInitializeRequest;
use Iyzipay\Request\RetrieveCheckoutFormRequest;
use Override;

class IyzicoPaymentGateway implements PaymentGatewayInterface
{
    #[Override]
    public function initializeCheckout(Payment $payment): array
    {
        $payment->loadMissing(['tableSession.table.restaurant', 'orderItems']);

        $prefix = (string) config('services.iyzico.prefix', 'QRMENU');
        $conversationId = "{$prefix}-PAY-{$payment->id}";
        $basketId = "{$prefix}-S{$payment->table_session_id}-P{$payment->id}";
        $priceStr = number_format($payment->amount / 100, 2, '.', '');

        $restaurant = $payment->tableSession?->table?->restaurant;
        $tableNumber = $payment->tableSession?->table?->table_number ?? 'Masa';
        $restaurantAddress = $restaurant?->name ? "{$restaurant->name} Restoran" : 'Restoran';

        $nickname = TableSessionGuest::query()
            ->where('table_session_id', $payment->table_session_id)
            ->where('guest_token', $payment->guest_token)
            ->value('nickname');

        $guestName = is_string($nickname) && trim($nickname) !== '' ? trim($nickname) : 'Misafir';

        $request = new CreateCheckoutFormInitializeRequest();
        $request->setLocale(Locale::TR);
        $request->setConversationId($conversationId);
        $request->setPrice($priceStr);
        $request->setPaidPrice($priceStr);
        $request->setCurrency(Currency::TL);
        $request->setBasketId($basketId);
        $request->setPaymentGroup(PaymentGroup::PRODUCT);
        $request->setCallbackUrl(route('payments.iyzico.callback'));

        $buyer = new Buyer();
        $buyer->setId((string) $payment->guest_token);
        $buyer->setName($guestName);
        $buyer->setSurname('Müşteri');
        $buyer->setGsmNumber('+905350000000');
        $buyer->setEmail('misafir@example.com');
        $buyer->setIdentityNumber('11111111111');
        $buyer->setRegistrationAddress($restaurantAddress);
        $buyer->setIp(request()->ip() ?: '127.0.0.1');
        $buyer->setCity('Istanbul');
        $buyer->setCountry('Turkey');
        $request->setBuyer($buyer);

        $address = new Address();
        $address->setContactName("{$guestName} Müşteri");
        $address->setCity('Istanbul');
        $address->setCountry('Turkey');
        $address->setAddress($restaurantAddress);
        $request->setShippingAddress($address);
        $request->setBillingAddress($address);

        $basketItems = [];
        $pivotSum = (int) $payment->orderItems->sum(fn ($item) => (int) $item->pivot->amount);

        if ($payment->split_type === 'by_items' && $payment->orderItems->isNotEmpty() && $pivotSum === $payment->amount) {
            foreach ($payment->orderItems as $item) {
                $basketItem = new BasketItem();
                $basketItem->setId("OI-{$item->id}");
                $basketItem->setName("[{$prefix}] {$item->product_name} x{$item->pivot->quantity}");
                $basketItem->setCategory1('QR Menü');
                $basketItem->setItemType(BasketItemType::PHYSICAL);
                $basketItem->setPrice(number_format(((int) $item->pivot->amount) / 100, 2, '.', ''));
                $basketItems[] = $basketItem;
            }
        } else {
            $basketItem = new BasketItem();
            $basketItem->setId("PAY-{$payment->id}");
            $basketItem->setName("[{$prefix}] {$tableNumber} Adisyon Ödemesi");
            $basketItem->setCategory1('QR Menü');
            $basketItem->setItemType(BasketItemType::PHYSICAL);
            $basketItem->setPrice($priceStr);
            $basketItems[] = $basketItem;
        }

        $request->setBasketItems($basketItems);

        $result = CheckoutFormInitialize::create($request, $this->options());

        if ($result->getStatus() !== 'success' || ! $result->getPaymentPageUrl()) {
            throw ValidationException::withMessages([
                'payment' => [$result->getErrorMessage() ?: 'iyzico ödeme oturumu başlatılamadı.'],
            ]);
        }

        return [
            'provider' => 'iyzico',
            'token' => $result->getToken(),
            'checkout_url' => $result->getPaymentPageUrl(),
            'reference_id' => $conversationId,
        ];
    }

    #[Override]
    public function retrieveCheckoutResult(string $token, string $conversationId): array
    {
        $request = new RetrieveCheckoutFormRequest();
        $request->setLocale(Locale::TR);
        $request->setConversationId($conversationId);
        $request->setToken($token);

        $result = CheckoutForm::retrieve($request, $this->options());

        $isSuccess = $result->getStatus() === 'success' && $result->getPaymentStatus() === 'SUCCESS';

        return [
            'status' => $isSuccess ? 'success' : 'failed',
            'payment_id' => $result->getPaymentId(),
            'paid_price_kurus' => (int) round(((float) $result->getPaidPrice()) * 100),
            'conversation_id' => $result->getConversationId(),
            'error_message' => $result->getErrorMessage(),
        ];
    }

    private function options(): Options
    {
        $options = new Options();
        $options->setApiKey((string) config('services.iyzico.api_key'));
        $options->setSecretKey((string) config('services.iyzico.secret_key'));
        $options->setBaseUrl((string) config('services.iyzico.base_url', 'https://sandbox-api.iyzipay.com'));

        return $options;
    }
}

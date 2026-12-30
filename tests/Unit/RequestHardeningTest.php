<?php

namespace Tests\Unit;

use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Requests\PaymentRequest;
use Tests\TestCase;

class RequestHardeningTest extends TestCase
{
    public function test_payment_request_uses_current_payment_and_transaction_enums(): void
    {
        $rules = (new PaymentRequest())->rules();

        $this->assertInstanceOf(\Illuminate\Validation\Rules\Enum::class, $rules['status'][2]);
        $this->assertInstanceOf(\Illuminate\Validation\Rules\Enum::class, $rules['type'][2]);
        $this->assertSame('decimal:0,2', $rules['amount'][1]);
        $this->assertSame('decimal:0,2', $rules['usd_amount'][1]);
        $this->assertNotSame('in:credit, debit, cancel', $rules['type'][2]);
        $this->assertCount(2, TransactionTypeEnum::cases());
    }

    public function test_index_request_limits_page_size(): void
    {
        $rules = (new IndexMethodRequest())->rules();

        $this->assertContains('between:1,100', $rules['per_page']);
    }
}

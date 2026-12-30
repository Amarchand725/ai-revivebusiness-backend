<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MerchantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->uuid,
            "federal_tax_id" => $this->federal_tax_id,
            "no_locations" => $this->no_locations,
            "business_years" => $this->business_years,
            "business_months" => $this->business_months,
            "ownership_type" => $this->ownership_type,
            "business_category" => $this->business_category,
            "avg_month_sales" => $this->avg_month_sales,
            "business_type" => $this->business_type,
            "business_name" => $this->business_name,
            "mid_number" => $this->mid_number,
            "business_description" => $this->business_description,
            "return_policy" => $this->return_policy,
            "delivery_days" => $this->delivery_days,
            "website" => $this->website,
            "fees_category" => $this->fees_category,
            "created_at" => $this->created_at?->format(DATE_FORMAT),
        ];
    }
}

<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\PaymentAccountResource;
use App\Models\PaymentAccount;
use App\Repositories\Contracts\PaymentAccountRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentAccountRepository extends BaseRepository implements PaymentAccountRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(PaymentAccount $model)
    {
        parent::__construct($model, PaymentAccountResource::class);
    }

    /**
     * Get search callback for PaymentAccount model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('daily_limit', 'like', "%{$search}%")
                ->orWhere('monthly_limit', 'like', "%{$search}%")
                ->orWhere('status', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        if (isset($payload['name'])) {
            $payload['data'] = $this->generateNMIAccountKey($payload['name']);
        }

        return parent::storeModel($payload, $isResource);
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        if (isset($payload['name'])) {
            $payload['data'] = $this->generateNMIAccountKey($payload['name']);
        }

        return parent::updateModel($model, $payload, $isResource);
    }


    /**
     * Generate NMI env key names (SK, PK, PROCESSOR_ID) from an account name.
     *
     * @param string $accountName
     * @return array
     */
    public function generateNMIAccountKey(string $accountName): array
    {
        // Split camelCase boundaries (e.g. "nandTest" -> "nand Test")
        $name = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '_', $accountName);

        // Treat space, hyphen, and underscore as word separators
        $name = preg_replace('/[\s\-_]+/', '_', $name);

        // Drop anything else, then collapse/trim stray underscores
        $name = preg_replace('/[^A-Za-z0-9_]/', '', $name);
        $name = trim(preg_replace('/_+/', '_', $name), '_');

        $prefix = strtoupper($name);

        return [
            "{$prefix}_SK",
            "{$prefix}_PK",
            "{$prefix}_PROCESSOR_ID",
        ];
    }

}

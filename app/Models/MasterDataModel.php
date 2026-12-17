<?php

namespace App\Models;

use CodeIgniter\Model;
use InvalidArgumentException;

class MasterDataModel extends Model
{
    /**
     * Whitelist configuration for master tables
     */
    private const MASTER_MAP = [
        'price_categories' => [
            'table'      => 'price_categories',
            'pk'         => 'category_id',
            'order'      => 'min_rate_idr ASC',
            'code_col'   => null,
            'name_col'   => 'category_name',
            'fields'     => ['category_name', 'min_rate_idr', 'max_rate_idr', 'description'],
        ],
        'districts' => [
            'table'      => 'districts',
            'pk'         => 'district_id',
            'order'      => 'district_code ASC',
            'code_col'   => 'district_code',
            'name_col'   => 'district_name',
            'fields'     => ['district_code', 'district_name'],
        ],
        'surface_types' => [
            'table'      => 'surface_types',
            'pk'         => 'surface_id',
            'order'      => 'surface_code ASC',
            'code_col'   => 'surface_code',
            'name_col'   => 'surface_name',
            'fields'     => ['surface_code', 'surface_name'],
        ],
        'facilities' => [
            'table'      => 'facilities',
            'pk'         => 'facility_id',
            'order'      => 'facility_name ASC',
            'code_col'   => null,
            'name_col'   => 'facility_name',
            'fields'     => ['facility_name'],
        ],
    ];

    private function getMeta(string $resource): array
    {
        $res = strtolower(trim($resource));
        if (! isset(self::MASTER_MAP[$res])) {
            throw new InvalidArgumentException("Master resource '{$resource}' tidak valid.");
        }
        return self::MASTER_MAP[$res];
    }

    /**
     * Retrieve all 6 master datasets simultaneously
     */
    public function getAllMaster(): array
    {
        $result = [];
        foreach (array_keys(self::MASTER_MAP) as $res) {
            $result[$res] = $this->getItems($res);
        }
        return $result;
    }

    public function getItems(string $resource): array
    {
        $meta = $this->getMeta($resource);
        return $this->db->table($meta['table'])
            ->orderBy($meta['order'])
            ->get()
            ->getResultArray();
    }

    public function getItem(string $resource, int $id): ?array
    {
        $meta = $this->getMeta($resource);
        return $this->db->table($meta['table'])
            ->where($meta['pk'], $id)
            ->get()
            ->getRowArray();
    }

    public function createItem(string $resource, array $data): array
    {
        $meta = $this->getMeta($resource);
        $insertData = [];
        foreach ($meta['fields'] as $f) {
            if (isset($data[$f])) {
                $insertData[$f] = trim((string) $data[$f]);
            }
        }

        $builder = $this->db->table($meta['table']);
        $builder->insert($insertData);
        $insertId = $this->db->insertID();
        cache()->delete('futsalmedan_master_all');

        return $this->getItem($resource, (int) $insertId);
    }

    public function updateItem(string $resource, int $id, array $data): ?array
    {
        $meta = $this->getMeta($resource);
        $updateData = [];
        foreach ($meta['fields'] as $f) {
            if (isset($data[$f])) {
                $updateData[$f] = trim((string) $data[$f]);
            }
        }

        if (! empty($updateData)) {
            $this->db->table($meta['table'])
                ->where($meta['pk'], $id)
                ->update($updateData);
            cache()->delete('futsalmedan_master_all');
        }

        return $this->getItem($resource, $id);
    }

    public function deleteItem(string $resource, int $id): bool
    {
        $meta = $this->getMeta($resource);
        $this->db->table($meta['table'])
            ->where($meta['pk'], $id)
            ->delete();

        $deleted = $this->db->affectedRows() > 0;
        if ($deleted) {
            cache()->delete('futsalmedan_master_all');
        }

        return $deleted;
    }
}

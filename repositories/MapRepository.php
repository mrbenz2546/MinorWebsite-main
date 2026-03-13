<?php
/**
 * MapRepository — Database queries for map + store_equipment tables.
 *
 * Tables: map, store_equipment
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class MapRepository extends BaseRepository
{
    // ========== READ ==========

    public function findById(int $id): ?array
    {
        return $this->fetchOne("SELECT * FROM map WHERE id = ?", "i", [$id]);
    }

    public function findAll(string $orderBy = 'place_name'): array
    {
        return $this->fetchAll("SELECT * FROM map ORDER BY $orderBy");
    }

    public function findWithCoordinates(): array
    {
        return $this->fetchAll(
            "SELECT id, place_name, lat, lng, google_map_link, contact_name, contact_phone
             FROM map WHERE lat IS NOT NULL AND lng IS NOT NULL ORDER BY place_name"
        );
    }

    public function getPlaceName(int $mapId): string
    {
        $row = $this->fetchOne("SELECT place_name FROM map WHERE id = ?", "i", [$mapId]);
        return $row['place_name'] ?? '';
    }

    public function getContact(int $mapId): array
    {
        $row = $this->fetchOne(
            "SELECT google_map_link, contact_name, contact_phone FROM map WHERE id = ?",
            "i", [$mapId]
        );
        return [
            'link'  => $row['google_map_link'] ?? '',
            'name'  => $row['contact_name'] ?? '',
            'phone' => $row['contact_phone'] ?? '',
        ];
    }

    public function getAllContacts(): array
    {
        $rows = $this->fetchAll("SELECT id, contact_name, contact_phone FROM map");
        $result = [];
        foreach ($rows as $r) {
            $result[$r['id']] = ['name' => $r['contact_name'] ?? '', 'phone' => $r['contact_phone'] ?? ''];
        }
        return $result;
    }

    // ========== WRITE ==========

    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO map (place_name, lat, lng, google_map_link, contact_name, contact_phone) VALUES (?, ?, ?, ?, ?, ?)",
            "sddsss",
            [$data['place_name'], $data['lat'], $data['lng'], $data['google_map_link'],
             $data['contact_name'], $data['contact_phone']]
        );
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute(
            "UPDATE map SET place_name=?, lat=?, lng=?, google_map_link=?, contact_name=?, contact_phone=? WHERE id=?",
            "sddsssi",
            [$data['place_name'], $data['lat'], $data['lng'], $data['google_map_link'],
             $data['contact_name'], $data['contact_phone'], $id]
        ) >= 0;
    }

    public function delete(int $id): bool
    {
        return $this->execute("DELETE FROM map WHERE id = ?", "i", [$id]) > 0;
    }

    public function hasLinkedWork(int $mapId): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt FROM work WHERE map_id = ?",
            "i", [$mapId]
        );
        return (int)($row['cnt'] ?? 0) > 0;
    }

    public function getUsedGroupNames(): array
    {
        return $this->fetchAll("SELECT DISTINCT group_name FROM store_equipment ORDER BY group_name");
    }

    public function getUsedEquipmentTypes(): array
    {
        return $this->fetchAll("SELECT DISTINCT equipment_type FROM store_equipment ORDER BY equipment_type");
    }

    // ========== Equipment ==========

    public function getEquipment(int $mapId): array
    {
        return $this->fetchAll(
            "SELECT * FROM store_equipment WHERE map_id = ? ORDER BY sort_order, group_name",
            "i", [$mapId]
        );
    }

    public function getActiveEquipment(int $mapId): array
    {
        return $this->fetchAll(
            "SELECT group_name, equipment_type, brand_model, serial_number
             FROM store_equipment WHERE map_id = ? AND status = 'active'
             ORDER BY group_name, sort_order, id",
            "i", [$mapId]
        );
    }

    public function saveEquipment(array $data): int
    {
        if (!empty($data['id'])) {
            $this->execute(
                "UPDATE store_equipment SET group_name=?, equipment_type=?, brand_model=?, serial_number=?, qty=?, status=?, note=?, sort_order=? WHERE id=?",
                "sssssissi",
                [$data['group_name'], $data['equipment_type'], $data['brand_model'], $data['serial_number'],
                 $data['qty'], $data['status'], $data['note'], $data['sort_order'], $data['id']]
            );
            return (int)$data['id'];
        }
        return $this->insert(
            "INSERT INTO store_equipment (map_id, group_name, equipment_type, brand_model, serial_number, qty, status, note, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            "issssissi",
            [$data['map_id'], $data['group_name'], $data['equipment_type'], $data['brand_model'],
             $data['serial_number'], $data['qty'], $data['status'], $data['note'], $data['sort_order']]
        );
    }

    public function deleteEquipment(int $id): bool
    {
        return $this->execute("DELETE FROM store_equipment WHERE id = ?", "i", [$id]) > 0;
    }
}

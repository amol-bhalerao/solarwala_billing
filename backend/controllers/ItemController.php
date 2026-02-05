<?php
/**
 * Item Controller
 * Handles item/product/service endpoints
 */

class ItemController
{
    private $item;

    public function __construct()
    {
        $this->item = new Item();
    }

    /**
     * GET /api/item
     * Get all items
     */
    public function getIndex()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;

            $result = $this->item->getAll($admin_id, $page, $per_page);

            ResponseHelper::paginated($result['items'], $result['total'], $page, $per_page);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/item/search
     * Search items
     */
    public function getSearch()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            if (!isset($_GET['q'])) {
                ResponseHelper::error('Search query required', [], 400);
            }

            $search_term = ValidationHelper::sanitizeString($_GET['q']);

            $items = $this->item->search($admin_id, $search_term);

            ResponseHelper::success($items, 'Items found', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/item
     * Create new item
     */
    public function postIndex()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['item_name', 'unit_price', 'purchase_price']);

            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Validate purchase price is numeric and non-negative
            if (isset($data['purchase_price']) && (!is_numeric($data['purchase_price']) || $data['purchase_price'] < 0)) {
                ResponseHelper::error('Invalid purchase price', ['purchase_price' => 'Must be a positive number'], 400);
            }

            // Validate unit price is numeric and non-negative
            if (!is_numeric($data['unit_price']) || $data['unit_price'] < 0) {
                ResponseHelper::error('Invalid unit price', ['unit_price' => 'Must be a positive number'], 400);
            }

            // Validate item_type if provided
            if (isset($data['item_type']) && !in_array($data['item_type'], ['Product', 'Service', 'Both'])) {
                ResponseHelper::error('Invalid item type', ['item_type' => 'Must be Product, Service, or Both'], 400);
            }

            // Validate HSN if provided and not empty
            if (!empty($data['hsn_code']) && !ValidationHelper::validateHSN($data['hsn_code'])) {
                ResponseHelper::error('Invalid HSN code', ['hsn_code' => 'Invalid HSN format'], 400);
            }

            // Validate SAC if provided and not empty
            if (!empty($data['sac_code']) && !ValidationHelper::validateSAC($data['sac_code'])) {
                ResponseHelper::error('Invalid SAC code', ['sac_code' => 'Invalid SAC format'], 400);
            }

            // Ensure empty HSN/SAC are set to null
            if (isset($data['hsn_code']) && $data['hsn_code'] === '') {
                $data['hsn_code'] = null;
            }
            if (isset($data['sac_code']) && $data['sac_code'] === '') {
                $data['sac_code'] = null;
            }

            // Create item
            $item_id = $this->item->create($admin_id, $data);

            if (!$item_id) {
                ResponseHelper::error('Failed to create item', [], 500);
            }

            $item = $this->item->getById($admin_id, $item_id);

            ResponseHelper::success($item, 'Item created successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/item/{id}
     * Get item by ID
     */
    public function getById($item_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $item = $this->item->getById($admin_id, $item_id);

            if (!$item) {
                ResponseHelper::error('Item not found', [], 404);
            }

            ResponseHelper::success($item, 'Item retrieved', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * PUT /api/item/{id}
     * Update item
     */
    public function putById($item_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate HSN if provided
            if (isset($data['hsn_code']) && !ValidationHelper::validateHSN($data['hsn_code'])) {
                ResponseHelper::error('Invalid HSN code', ['hsn_code' => 'Invalid HSN format'], 400);
            }

            // Validate SAC if provided
            if (isset($data['sac_code']) && !ValidationHelper::validateSAC($data['sac_code'])) {
                ResponseHelper::error('Invalid SAC code', ['sac_code' => 'Invalid SAC format'], 400);
            }

            if ($this->item->update($admin_id, $item_id, $data)) {
                $item = $this->item->getById($admin_id, $item_id);
                ResponseHelper::success($item, 'Item updated successfully', 200);
            } else {
                ResponseHelper::error('Failed to update item', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * DELETE /api/item/{id}
     * Delete item
     */
    public function deleteById($item_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            if ($this->item->delete($admin_id, $item_id)) {
                ResponseHelper::success([], 'Item deleted successfully', 200);
            } else {
                ResponseHelper::error('Failed to delete item', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>
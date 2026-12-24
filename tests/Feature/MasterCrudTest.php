<?php

namespace Tests\Feature;

use App\Models\MasterFieldType;
use App\Models\MasterTemplate;
use App\Models\MasterTemplateCategory;
use Tests\TestCase;

class MasterCrudTest extends TestCase
{
    /**
     * Test Master Field Type CRUD operations.
     */
    public function test_master_field_type_crud_operations()
    {
        // 1. LIST
        $listResponse = $this->getJson('/api/master-field-type/list');
        $listResponse->assertStatus(200)
                     ->assertJson(['status' => true]);

        // 2. CREATE
        $createData = [
            'name' => 'Matrix Grid',
            'type_key' => 'matrix_grid_' . time(),
            'category' => 'evaluation',
            'icon' => 'grid',
            'description' => 'Multi-criteria evaluation grid for rubric assessment',
            'default_config' => [
                'rows' => ['Criteria 1', 'Criteria 2'],
                'columns' => ['Poor', 'Average', 'Good', 'Excellent'],
            ],
            'sort_order' => 99,
            'status' => 1,
        ];

        $createResponse = $this->postJson('/api/master-field-type/add', $createData);
        $createResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.name', 'Matrix Grid');

        $createdId = $createResponse->json('data.id');
        $this->assertNotNull($createdId);

        // 3. DETAIL
        $detailResponse = $this->getJson("/api/master-field-type/detail/{$createdId}");
        $detailResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.id', $createdId);

        // 4. UPDATE
        $updateResponse = $this->postJson('/api/master-field-type/update', [
            'id' => $createdId,
            'name' => 'Evaluation Matrix Grid',
            'description' => 'Updated description for rubric assessment',
        ]);
        $updateResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.name', 'Evaluation Matrix Grid');

        // 5. CHANGE STATUS
        $statusResponse = $this->postJson("/api/master-field-type/change-status/{$createdId}", [
            'status' => 0,
        ]);
        $statusResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.status', 0);

        // 6. DELETE
        $deleteResponse = $this->postJson("/api/master-field-type/delete", ['id' => $createdId]);
        $deleteResponse->assertStatus(200)
                       ->assertJson(['status' => true]);

        $this->assertNull(MasterFieldType::find($createdId));
    }

    /**
     * Test Master Template Category CRUD operations.
     */
    public function test_master_template_category_crud_operations()
    {
        // 1. LIST
        $listResponse = $this->getJson('/api/master-template-category/list');
        $listResponse->assertStatus(200)
                     ->assertJson(['status' => true]);

        // 2. CREATE
        $createData = [
            'name' => 'Scholarship & Financial Aid ' . time(),
            'description' => 'Need-based and merit-based institutional scholarship applications.',
            'icon' => 'award',
            'sort_order' => 10,
            'status' => 1,
        ];

        $createResponse = $this->postJson('/api/master-template-category/add', $createData);
        $createResponse->assertStatus(200)
                       ->assertJson(['status' => true]);

        $createdId = $createResponse->json('data.id');
        $this->assertNotNull($createdId);

        // 3. DETAIL
        $detailResponse = $this->getJson("/api/master-template-category/detail/{$createdId}");
        $detailResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.id', $createdId);

        // 4. UPDATE
        $updateResponse = $this->postJson('/api/master-template-category/update', [
            'id' => $createdId,
            'description' => 'Updated scholarship category description.',
        ]);
        $updateResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.description', 'Updated scholarship category description.');

        // 5. CHANGE STATUS
        $statusResponse = $this->postJson("/api/master-template-category/change-status/{$createdId}");
        $statusResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.status', 0);

        // 6. DELETE
        $deleteResponse = $this->postJson("/api/master-template-category/delete", ['id' => $createdId]);
        $deleteResponse->assertStatus(200)
                       ->assertJson(['status' => true]);

        $this->assertNull(MasterTemplateCategory::find($createdId));
    }

    /**
     * Test Master Template CRUD and duplicate operations.
     */
    public function test_master_template_crud_operations()
    {
        $category = MasterTemplateCategory::first();
        $this->assertNotNull($category, 'Category must exist from seeder');

        // 1. LIST
        $listResponse = $this->getJson('/api/master-template/list');
        $listResponse->assertStatus(200)
                     ->assertJson(['status' => true]);

        // 2. CREATE
        $templateData = [
            'name' => 'Hostel Room Allotment Form ' . time(),
            'category_id' => $category->id,
            'description' => 'Application form for semester hostel room allocation.',
            'is_featured' => true,
            'sort_order' => 5,
            'json' => [
                'title' => 'Hostel Allotment Application',
                'fields' => [
                    [
                        'id' => 'hostel_1',
                        'type' => 'short_answer',
                        'label' => 'Student Registration Number',
                        'required' => true,
                    ],
                    [
                        'id' => 'hostel_2',
                        'type' => 'dropdown',
                        'label' => 'Preferred Room Type',
                        'options' => ['Single AC', 'Double Non-AC', 'Triple Non-AC'],
                        'required' => true,
                    ],
                ],
            ],
            'status' => 1,
        ];

        $createResponse = $this->postJson('/api/master-template/add', $templateData);
        $createResponse->assertStatus(200)
                       ->assertJson(['status' => true]);

        $createdId = $createResponse->json('data.id');
        $this->assertNotNull($createdId);

        // 3. DETAIL
        $detailResponse = $this->getJson("/api/master-template/detail/{$createdId}");
        $detailResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.id', $createdId)
                       ->assertJsonPath('data.category.id', $category->id);

        // 4. UPDATE
        $updateResponse = $this->postJson('/api/master-template/update', [
            'id' => $createdId,
            'description' => 'Updated hostel room allocation guidelines.',
        ]);
        $updateResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.description', 'Updated hostel room allocation guidelines.');

        // 5. DUPLICATE
        $duplicateResponse = $this->postJson("/api/master-template/duplicate/{$createdId}");
        $duplicateResponse->assertStatus(200)
                          ->assertJson(['status' => true]);
        $duplicateId = $duplicateResponse->json('data.id');
        $this->assertNotNull($duplicateId);
        $this->assertNotEquals($createdId, $duplicateId);

        // Cleanup duplicated template
        MasterTemplate::destroy($duplicateId);

        // 6. CHANGE STATUS
        $statusResponse = $this->postJson("/api/master-template/change-status/{$createdId}", [
            'status' => 0,
        ]);
        $statusResponse->assertStatus(200)
                       ->assertJson(['status' => true])
                       ->assertJsonPath('data.status', 0);

        // 7. DELETE
        $deleteResponse = $this->postJson("/api/master-template/delete", ['id' => $createdId]);
        $deleteResponse->assertStatus(200)
                       ->assertJson(['status' => true]);

        $this->assertNull(MasterTemplate::find($createdId));
    }
}

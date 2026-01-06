<?php
/**
 * Centralized SEO Manager
 * Handles all SEO operations for cms_seo_pages table
 */

class SEOManager {
    private $db;
    
    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }
    
    /**
     * Create or update SEO entry for a page
     * @param string $pageIdentifier - e.g., 'service/fire-safety' or 'home'
     * @param array $seoData - SEO fields
     * @return bool Success status
     */
    public function upsertSEO($pageIdentifier, $seoData) {
        try {
            // Check if entry exists
            $checkQuery = "SELECT id FROM cms_seo_pages WHERE page_identifier = :page_identifier";
            $stmt = $this->db->prepare($checkQuery);
            $stmt->execute([':page_identifier' => $pageIdentifier]);
            $exists = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($exists) {
                // Update existing entry
                return $this->updateSEO($pageIdentifier, $seoData);
            } else {
                // Create new entry
                return $this->createSEO($pageIdentifier, $seoData);
            }
        } catch (PDOException $e) {
            error_log("SEOManager::upsertSEO Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create new SEO entry
     */
    private function createSEO($pageIdentifier, $seoData) {
        $query = "
            INSERT INTO cms_seo_pages (
                page_identifier,
                page_name,
                meta_title,
                meta_description,
                meta_keywords,
                canonical_url,
                robots_index,
                robots_follow,
                og_title,
                og_description,
                og_image,
                og_type,
                twitter_card,
                twitter_title,
                twitter_description,
                schema_type,
                created_at,
                updated_at
            ) VALUES (
                :page_identifier,
                :page_name,
                :meta_title,
                :meta_description,
                :meta_keywords,
                :canonical_url,
                :robots_index,
                :robots_follow,
                :og_title,
                :og_description,
                :og_image,
                :og_type,
                :twitter_card,
                :twitter_title,
                :twitter_description,
                :schema_type,
                NOW(),
                NOW()
            )
        ";
        
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':page_identifier' => $pageIdentifier,
            ':page_name' => $seoData['page_name'] ?? '',
            ':meta_title' => $seoData['meta_title'] ?? null,
            ':meta_description' => $seoData['meta_description'] ?? null,
            ':meta_keywords' => $seoData['meta_keywords'] ?? null,
            ':canonical_url' => $seoData['canonical_url'] ?? null,
            ':robots_index' => isset($seoData['robots_index']) ? (int)$seoData['robots_index'] : 1,
            ':robots_follow' => isset($seoData['robots_follow']) ? (int)$seoData['robots_follow'] : 1,
            ':og_title' => $seoData['og_title'] ?? null,
            ':og_description' => $seoData['og_description'] ?? null,
            ':og_image' => $seoData['og_image'] ?? null,
            ':og_type' => $seoData['og_type'] ?? 'website',
            ':twitter_card' => $seoData['twitter_card'] ?? 'summary_large_image',
            ':twitter_title' => $seoData['twitter_title'] ?? null,
            ':twitter_description' => $seoData['twitter_description'] ?? null,
            ':schema_type' => $seoData['schema_type'] ?? 'WebPage'
        ]);
    }
    
    /**
     * Update existing SEO entry
     * Only updates fields that are provided in $seoData
     */
    private function updateSEO($pageIdentifier, $seoData) {
        // Build dynamic update query based on provided fields
        $updateFields = [];
        $params = [':page_identifier' => $pageIdentifier];
        
        $fieldMapping = [
            'page_name' => 'page_name',
            'meta_title' => 'meta_title',
            'meta_description' => 'meta_description',
            'meta_keywords' => 'meta_keywords',
            'canonical_url' => 'canonical_url',
            'robots_index' => 'robots_index',
            'robots_follow' => 'robots_follow',
            'og_title' => 'og_title',
            'og_description' => 'og_description',
            'og_image' => 'og_image',
            'og_type' => 'og_type',
            'twitter_card' => 'twitter_card',
            'twitter_title' => 'twitter_title',
            'twitter_description' => 'twitter_description',
            'schema_type' => 'schema_type'
        ];
        
        foreach ($fieldMapping as $key => $dbField) {
            if (array_key_exists($key, $seoData)) {
                $updateFields[] = "$dbField = :$key";
                $params[":$key"] = $seoData[$key];
            }
        }
        
        // If no fields to update, return true
        if (empty($updateFields)) {
            return true;
        }
        
        // Add updated_at timestamp
        $updateFields[] = "updated_at = NOW()";
        
        $query = "
            UPDATE cms_seo_pages SET
                " . implode(', ', $updateFields) . "
            WHERE page_identifier = :page_identifier
        ";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }
    
    /**
     * Update page identifier when slug changes
     * @param string $oldIdentifier - e.g., 'service/old-slug'
     * @param string $newIdentifier - e.g., 'service/new-slug'
     * @return bool Success status
     */
    public function updatePageIdentifier($oldIdentifier, $newIdentifier) {
        try {
            $query = "UPDATE cms_seo_pages SET page_identifier = :new_identifier, updated_at = NOW() WHERE page_identifier = :old_identifier";
            $stmt = $this->db->prepare($query);
            return $stmt->execute([
                ':old_identifier' => $oldIdentifier,
                ':new_identifier' => $newIdentifier
            ]);
        } catch (PDOException $e) {
            error_log("SEOManager::updatePageIdentifier Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete SEO entry
     * @param string $pageIdentifier
     * @return bool Success status
     */
    public function deleteSEO($pageIdentifier) {
        try {
            $query = "DELETE FROM cms_seo_pages WHERE page_identifier = :page_identifier";
            $stmt = $this->db->prepare($query);
            return $stmt->execute([':page_identifier' => $pageIdentifier]);
        } catch (PDOException $e) {
            error_log("SEOManager::deleteSEO Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get SEO data by page identifier
     * @param string $pageIdentifier
     * @return array|null SEO data or null if not found
     */
    public function getSEO($pageIdentifier) {
        try {
            $query = "SELECT * FROM cms_seo_pages WHERE page_identifier = :page_identifier";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':page_identifier' => $pageIdentifier]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("SEOManager::getSEO Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Create default SEO data from content
     * Useful when creating new content
     */
    public function createDefaultSEO($type, $slug, $title, $description = '', $image = '') {
        $pageIdentifier = $type . '/' . $slug;
        
        $seoData = [
            'page_name' => $title,
            'meta_title' => $title,
            'meta_description' => $description,
            'meta_keywords' => '',
            'canonical_url' => '',
            'robots_index' => 1,
            'robots_follow' => 1,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => $image,
            'og_type' => $type === 'blog-details' ? 'article' : 'website',
            'twitter_card' => 'summary_large_image',
            'twitter_title' => $title,
            'twitter_description' => $description,
            'schema_type' => $this->getSchemaType($type)
        ];
        
        return $this->createSEO($pageIdentifier, $seoData);
    }
    
    /**
     * Get appropriate schema type based on content type
     */
    private function getSchemaType($type) {
        $schemaMap = [
            'service' => 'Service',
            'project' => 'WebPage',
            'blog-details' => 'Article',
            'career-details' => 'JobPosting'
        ];
        
        return $schemaMap[$type] ?? 'WebPage';
    }
    
    /**
     * List all SEO entries with optional filtering
     * @param string $type - Filter by type (service, project, blog, career, static)
     * @return array SEO entries
     */
    public function listSEO($type = null) {
        try {
            if ($type === 'static') {
                // Static pages don't have slash in identifier
                $query = "SELECT * FROM cms_seo_pages WHERE page_identifier NOT LIKE '%/%' ORDER BY page_identifier";
                $stmt = $this->db->prepare($query);
                $stmt->execute();
            } elseif ($type) {
                // Filter by type prefix
                $query = "SELECT * FROM cms_seo_pages WHERE page_identifier LIKE :pattern ORDER BY page_identifier";
                $stmt = $this->db->prepare($query);
                $stmt->execute([':pattern' => $type . '/%']);
            } else {
                // All entries
                $query = "SELECT * FROM cms_seo_pages ORDER BY page_identifier";
                $stmt = $this->db->prepare($query);
                $stmt->execute();
            }
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("SEOManager::listSEO Error: " . $e->getMessage());
            return [];
        }
    }
}

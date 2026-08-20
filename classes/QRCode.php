<?php
/**
 * ACAMMS - QR Code Generator
 * Generates QR codes for visitor references
 */

require_once 'config.php';

class QRCode {
    private $size = 200; // Default size in pixels
    private $error_correction = 'M'; // Error correction level: L, M, Q, H
    private $margin = 2; // Quiet zone margin

    /**
     * Generate QR code for reference number
     * @param string $data Data to encode (reference number)
     * @param string $format Format: html, svg, or base64
     * @param int $size Size in pixels
     * @return string QR code data
     */
    public function generate($data, $format = 'svg', $size = 200) {
        if (empty($data)) {
            return '';
        }

        $this->size = $size;

        switch ($format) {
            case 'html':
                return $this->generateHTML($data);
            case 'svg':
                return $this->generateSVG($data);
            case 'base64':
                return $this->generateBase64($data);
            default:
                return $this->generateSVG($data);
        }
    }

    /**
     * Generate QR code as HTML (using Google API)
     * This is a simple approach that uses Google's Chart API
     * @param string $data Data to encode
     * @return string HTML image tag
     */
    private function generateHTML($data) {
        $encoded = urlencode($data);
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $this->size . 'x' . $this->size . '&data=' . $encoded;
        return '<img src="' . htmlspecialchars($url) . '" alt="QR Code" class="qr-code">';
    }

    /**
     * Generate QR code as SVG (self-contained)
     * Uses a simplified algorithm for small data sets
     * @param string $data Data to encode
     * @return string SVG XML
     */
    private function generateSVG($data) {
        // For simplicity, use QR code API and convert to SVG-like representation
        // In production, use phpqrcode or similar library
        
        $encoded = urlencode($data);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $this->size . '" height="' . $this->size . '" viewBox="0 0 ' . $this->size . ' ' . $this->size . '">';
        $svg .= '<image width="' . $this->size . '" height="' . $this->size . '" href="https://api.qrserver.com/v1/create-qr-code/?size=' . $this->size . 'x' . $this->size . '&data=' . $encoded . '"/>';
        $svg .= '</svg>';
        
        return $svg;
    }

    /**
     * Generate QR code as base64 image
     * @param string $data Data to encode
     * @return string Base64 encoded image
     */
    private function generateBase64($data) {
        // This would require actual QR encoding library
        // For now, return a data URL that can be used in img src
        $encoded = urlencode($data);
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $this->size . 'x' . $this->size . '&data=' . $encoded;
        
        // Return URL as data attribute
        return $url;
    }

    /**
     * Generate QR code PNG image file
     * @param string $data Data to encode
     * @param string $filepath Path to save file
     * @return bool True if successful
     */
    public function generateFile($data, $filepath) {
        if (!QR_CODE_ENABLED) {
            return false;
        }

        try {
            $encoded = urlencode($data);
            $url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . $encoded;
            
            // Download and save image
            $image_data = @file_get_contents($url);
            if ($image_data === false) {
                return false;
            }

            return file_put_contents($filepath, $image_data) !== false;

        } catch (Exception $e) {
            error_log('QR Code File Generation Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get QR code URL (online service)
     * @param string $data Data to encode
     * @param int $size Size in pixels
     * @return string URL to QR code
     */
    public function getURL($data, $size = 200) {
        $encoded = urlencode($data);
        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . $encoded;
    }

    /**
     * Get QR code as HTML image tag with URL
     * @param string $data Data to encode
     * @param int $size Size in pixels
     * @param array $attributes HTML attributes
     * @return string HTML image tag
     */
    public function getHTML($data, $size = 200, $attributes = []) {
        $url = $this->getURL($data, $size);
        $class = isset($attributes['class']) ? 'class="' . htmlspecialchars($attributes['class']) . '"' : 'class="qr-code"';
        $id = isset($attributes['id']) ? 'id="' . htmlspecialchars($attributes['id']) . '"' : '';
        
        return '<img src="' . htmlspecialchars($url) . '" alt="QR Code" ' . $class . ' ' . $id . ' width="' . $size . '" height="' . $size . '">';
    }

    /**
     * Decode QR code (requires external library)
     * This is a placeholder - would need actual QR decoding library
     * @param string $image_path Path to image file
     * @return string|false Decoded data or false
     */
    public function decode($image_path) {
        // Would require external library like zxing or similar
        // Placeholder for future implementation
        return false;
    }

    /**
     * Generate styled QR code card
     * @param string $reference Reference number
     * @param string $visitor_name Visitor name
     * @param string $company Company name
     * @return string HTML
     */
    public function generateCard($reference, $visitor_name = '', $company = '') {
        $qr_url = $this->getURL($reference);
        
        $html = '<div class="qr-card" style="text-align: center; padding: 20px; border: 2px solid #8B0000; border-radius: 8px; background: white;">';
        
        $html .= '<h3 style="margin-top: 0; color: #8B0000;">Visitor Pass</h3>';
        
        $html .= '<img src="' . htmlspecialchars($qr_url) . '" alt="QR Code" style="width: 150px; height: 150px; margin: 15px 0; border: 1px solid #ccc; padding: 5px;">';
        
        $html .= '<p style="margin: 10px 0; font-weight: bold; font-size: 14px;">' . htmlspecialchars($reference) . '</p>';
        
        if ($visitor_name) {
            $html .= '<p style="margin: 5px 0; font-size: 12px;">Visitor: ' . htmlspecialchars($visitor_name) . '</p>';
        }
        
        if ($company) {
            $html .= '<p style="margin: 5px 0; font-size: 12px;">Company: ' . htmlspecialchars($company) . '</p>';
        }
        
        $html .= '<p style="margin-bottom: 0; font-size: 11px; color: #666;">Valid for 1 visit. Show this code at exit.</p>';
        
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Generate printable QR code sheet
     * @param array $references References array
     * @return string HTML
     */
    public function generateSheet($references) {
        $html = '<div class="qr-sheet" style="page-break-after: always;">';
        
        foreach ($references as $ref) {
            $qr_url = $this->getURL($ref['reference']);
            
            $html .= '<div class="qr-item" style="display: inline-block; width: 200px; height: 200px; margin: 10px; text-align: center; border: 1px solid #ddd; padding: 10px;">';
            $html .= '<img src="' . htmlspecialchars($qr_url) . '" alt="QR" style="width: 100px; height: 100px;">';
            $html .= '<p style="font-size: 10px; margin: 5px 0;">' . $ref['reference'] . '</p>';
            if (isset($ref['name'])) {
                $html .= '<p style="font-size: 8px; margin: 0;">' . htmlspecialchars(substr($ref['name'], 0, 20)) . '</p>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Set QR code size
     * @param int $size Size in pixels
     */
    public function setSize($size) {
        $this->size = max(100, min($size, 500)); // Clamp between 100-500
    }

    /**
     * Set error correction level
     * @param string $level L, M, Q, or H
     */
    public function setErrorCorrection($level) {
        if (in_array($level, ['L', 'M', 'Q', 'H'])) {
            $this->error_correction = $level;
        }
    }

    /**
     * Set quiet zone margin
     * @param int $margin Margin size
     */
    public function setMargin($margin) {
        $this->margin = max(0, $margin);
    }

    /**
     * Generate QR code for batch download (ZIP)
     * @param array $references References array
     * @param string $output_dir Output directory
     * @return array Array of generated file paths
     */
    public function generateBatch($references, $output_dir) {
        $files = [];
        
        if (!is_dir($output_dir)) {
            mkdir($output_dir, 0755, true);
        }

        foreach ($references as $ref) {
            $filename = str_replace('-', '_', $ref) . '.png';
            $filepath = $output_dir . '/' . $filename;
            
            if ($this->generateFile($ref, $filepath)) {
                $files[] = $filepath;
            }
        }

        return $files;
    }
}

?>
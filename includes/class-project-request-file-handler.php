<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_file_handler {

    public static function handle_upload( $file ) {
        if ( empty( $file['name'] ) ) {
            return '';
        }

        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        
        // Set upload directory
        $upload_dir = wp_upload_dir();
        $project_requests_dir = $upload_dir['basedir'] . '/project-requests';
        
        // Create directory if it doesn't exist
        if ( ! file_exists( $project_requests_dir ) ) {
            wp_mkdir_p( $project_requests_dir );
        }
        
        // Generate unique filename
        $file_extension = pathinfo( $file['name'], PATHINFO_EXTENSION );
        $filename = uniqid( 'pr_' ) . '.' . $file_extension;
        $file_path = $project_requests_dir . '/' . $filename;
        
        // Move uploaded file
        if ( move_uploaded_file( $file['tmp_name'], $file_path ) ) {
            // Process file based on type
            $file_extension = strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) );
            
            if ( self::is_image( $file_path ) ) {
                // Compress images
                self::compress_image( $file_path );
            } elseif ( in_array( $file_extension, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp'] ) ) {
                // Videos - could add compression here if needed
                // For now, just validate and store
                error_log( 'Project Request Plugin: Video file uploaded - ' . $filename );
            } elseif ( in_array( $file_extension, ['pdf', 'doc', 'docx', 'txt', 'rtf', 'odt'] ) ) {
                // Documents - just validate and store
                error_log( 'Project Request Plugin: Document file uploaded - ' . $filename );
            }
            
            // Return URL
            return $upload_dir['baseurl'] . '/project-requests/' . $filename;
        }
        
        return '';
    }

    private static function is_image( $file_path ) {
        $image_types = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff', 'svg'];
        $extension = strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) );
        return in_array( $extension, $image_types );
    }

    private static function compress_image( $file_path ) {
        $max_width = 1920;
        $max_height = 1080;
        $quality = 85;
        
        $image_info = getimagesize( $file_path );
        if ( ! $image_info ) {
            return false;
        }
        
        $original_width = $image_info[0];
        $original_height = $image_info[1];
        $mime_type = $image_info['mime'];
        
        // Calculate new dimensions
        $ratio = min( $max_width / $original_width, $max_height / $original_height );
        
        if ( $ratio >= 1 ) {
            // Image is already smaller than max dimensions, just optimize quality
            self::optimize_image_quality( $file_path, $quality );
            return true;
        }
        
        $new_width = intval( $original_width * $ratio );
        $new_height = intval( $original_height * $ratio );
        
        // Create image resource based on type
        switch ( $mime_type ) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg( $file_path );
                break;
            case 'image/png':
                $source = imagecreatefrompng( $file_path );
                break;
            case 'image/gif':
                $source = imagecreatefromgif( $file_path );
                break;
            case 'image/webp':
                $source = imagecreatefromwebp( $file_path );
                break;
            case 'image/bmp':
                if ( function_exists( 'imagecreatefrombmp' ) ) {
                    $source = imagecreatefrombmp( $file_path );
                } else {
                    return false;
                }
                break;
            case 'image/tiff':
                // TIFF support may require additional libraries
                if ( function_exists( 'imagecreatefromtiff' ) ) {
                    $source = call_user_func( 'imagecreatefromtiff', $file_path );
                } else {
                    return false;
                }
                break;
            case 'image/svg+xml':
                // SVG files don't need compression as they're vector-based
                return true;
            default:
                return false;
        }
        
        if ( ! $source ) {
            return false;
        }
        
        // Create new image
        $destination = imagecreatetruecolor( $new_width, $new_height );
        
        // Preserve transparency for PNG and GIF
        if ( $mime_type === 'image/png' || $mime_type === 'image/gif' ) {
            imagealphablending( $destination, false );
            imagesavealpha( $destination, true );
            $transparent = imagecolorallocatealpha( $destination, 255, 255, 255, 127 );
            imagefilledrectangle( $destination, 0, 0, $new_width, $new_height, $transparent );
        }
        
        // Resize image
        imagecopyresampled( $destination, $source, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height );
        
        // Save compressed image
        $result = false;
        switch ( $mime_type ) {
            case 'image/jpeg':
                $result = imagejpeg( $destination, $file_path, $quality );
                break;
            case 'image/png':
                $result = imagepng( $destination, $file_path, 9 );
                break;
            case 'image/gif':
                $result = imagegif( $destination, $file_path );
                break;
            case 'image/webp':
                $result = imagewebp( $destination, $file_path, $quality );
                break;
            case 'image/bmp':
                if ( function_exists( 'imagebmp' ) ) {
                    $result = imagebmp( $destination, $file_path );
                } else {
                    // Fallback to PNG if BMP save not supported
                    $result = imagepng( $destination, $file_path, 9 );
                }
                break;
            case 'image/tiff':
                if ( function_exists( 'imagetiff' ) ) {
                    $result = call_user_func( 'imagetiff', $destination, $file_path );
                } else {
                    // Fallback to PNG if TIFF save not supported
                    $result = imagepng( $destination, $file_path, 9 );
                }
                break;
        }
        
        // Clean up
        imagedestroy( $source );
        imagedestroy( $destination );
        
        return $result;
    }

    private static function optimize_image_quality( $file_path, $quality ) {
        $image_info = getimagesize( $file_path );
        if ( ! $image_info ) {
            return false;
        }
        
        $mime_type = $image_info['mime'];
        
        // Create image resource
        switch ( $mime_type ) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg( $file_path );
                if ( $source ) {
                    $result = imagejpeg( $source, $file_path, $quality );
                    imagedestroy( $source );
                    return $result;
                }
                break;
            case 'image/webp':
                $source = imagecreatefromwebp( $file_path );
                if ( $source ) {
                    $result = imagewebp( $source, $file_path, $quality );
                    imagedestroy( $source );
                    return $result;
                }
                break;
            case 'image/png':
                $source = imagecreatefrompng( $file_path );
                if ( $source ) {
                    $result = imagepng( $source, $file_path, 9 );
                    imagedestroy( $source );
                    return $result;
                }
                break;
            case 'image/svg+xml':
                // SVG files don't need quality optimization
                return true;
        }
        
        return false;
    }

    public static function get_file_type_info( $file_path ) {
        $extension = strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) );
        $file_info = [
            'extension' => $extension,
            'type' => 'unknown',
            'category' => 'other',
            'icon' => '📁',
            'compressed' => false
        ];

        // Images
        if ( in_array( $extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff', 'svg'] ) ) {
            $file_info['type'] = 'image';
            $file_info['category'] = 'media';
            $file_info['icon'] = '📷';
            $file_info['compressed'] = true;
        }
        // Documents
        elseif ( in_array( $extension, ['pdf', 'doc', 'docx', 'txt', 'rtf', 'odt'] ) ) {
            $file_info['type'] = 'document';
            $file_info['category'] = 'document';
            $file_info['icon'] = '📄';
        }
        // Videos
        elseif ( in_array( $extension, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp'] ) ) {
            $file_info['type'] = 'video';
            $file_info['category'] = 'media';
            $file_info['icon'] = '🎥';
        }
        // Audio
        elseif ( in_array( $extension, ['mp3', 'wav', 'ogg', 'm4a'] ) ) {
            $file_info['type'] = 'audio';
            $file_info['category'] = 'media';
            $file_info['icon'] = '🎵';
        }

        return $file_info;
    }

    public static function get_file_size_formatted( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return 'Unknown';
        }
        
        $bytes = filesize( $file_path );
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ( $i = 0; $bytes > 1024 && $i < count( $units ) - 1; $i++ ) {
            $bytes /= 1024;
        }
        
        return round( $bytes, 2 ) . ' ' . $units[$i];
    }

    public static function validate_file( $file ) {
        $max_size = 50 * 1024 * 1024; // 50MB for videos, 10MB for others
        $allowed_types = [
            // Images
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff', 'svg',
            // Documents
            'pdf', 'doc', 'docx', 'txt', 'rtf', 'odt',
            // Videos
            'mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp',
            // Audio (bonus)
            'mp3', 'wav', 'ogg', 'm4a'
        ];
        
        // Check file size
        $file_extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        $video_extensions = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp'];
        
        // Videos can be larger
        if ( in_array( $file_extension, $video_extensions ) ) {
            $max_size = 100 * 1024 * 1024; // 100MB for videos
        }
        
        if ( $file['size'] > $max_size ) {
            $max_size_mb = $max_size / (1024 * 1024);
            return new WP_Error( 'file_too_large', "File size exceeds {$max_size_mb}MB limit." );
        }
        
        // Check file type
        if ( ! in_array( $file_extension, $allowed_types ) ) {
            return new WP_Error( 'invalid_file_type', 'File type not allowed. Allowed types: Images (JPG, PNG, GIF, WebP, BMP, TIFF, SVG), Documents (PDF, DOC, DOCX, TXT, RTF, ODT), Videos (MP4, AVI, MOV, WMV, FLV, WebM, MKV, 3GP), Audio (MP3, WAV, OGG, M4A)' );
        }
        
        // Check for malicious files
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        $mime_type = finfo_file( $finfo, $file['tmp_name'] );
        finfo_close( $finfo );
        
        $allowed_mimes = [
            // Images
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff', 'image/svg+xml',
            // Documents
            'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain', 'application/rtf', 'application/vnd.oasis.opendocument.text',
            // Videos
            'video/mp4', 'video/avi', 'video/quicktime', 'video/x-ms-wmv', 'video/x-flv', 'video/webm', 'video/x-matroska', 'video/3gpp',
            // Audio
            'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/mp4'
        ];
        
        if ( ! in_array( $mime_type, $allowed_mimes ) ) {
            return new WP_Error( 'invalid_mime_type', 'File type not allowed or file may be corrupted.' );
        }
        
        return true;
    }
}

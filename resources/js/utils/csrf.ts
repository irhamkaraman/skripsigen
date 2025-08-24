/**
 * CSRF Token utility functions
 * Handles CSRF token management and response validation
 */

/**
 * Get current CSRF token from meta tag
 */
export const getCsrfToken = (): string => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return token || '';
};

/**
 * Refresh CSRF token by making a request to get new token
 */
export const refreshCsrfToken = async (): Promise<string> => {
    try {
        const response = await fetch('/api/csrf-token', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            }
        });

        if (response.ok) {
            const data = await response.json();
            if (data.token) {
                // Update meta tag with new token
                const metaTag = document.querySelector('meta[name="csrf-token"]');
                if (metaTag) {
                    metaTag.setAttribute('content', data.token);
                }
                return data.token;
            }
        }
        
        throw new Error('Failed to refresh CSRF token');
    } catch (error) {
        console.error('Error refreshing CSRF token:', error);
        throw error;
    }
};

/**
 * Check if response is JSON by examining content-type header
 */
export const isJsonResponse = (response: Response): boolean => {
    const contentType = response.headers.get('content-type');
    return contentType !== null && contentType.includes('application/json');
};

/**
 * Safe JSON parsing with content-type validation
 */
export const safeJsonParse = async (response: Response): Promise<any> => {
    // Check if response is actually JSON
    if (!isJsonResponse(response)) {
        const text = await response.text();
        
        // If response contains HTML (like error pages), throw descriptive error
        if (text.includes('<!DOCTYPE') || text.includes('<html>')) {
            throw new Error('Server returned HTML instead of JSON. This usually indicates a CSRF token issue or server error.');
        }
        
        throw new Error(`Expected JSON response but got: ${response.headers.get('content-type')}`);
    }
    
    return await response.json();
};

/**
 * Make API request with automatic CSRF token refresh on failure
 */
export const makeApiRequest = async (url: string, options: RequestInit = {}): Promise<Response> => {
    // Ensure headers object exists
    const headers = new Headers(options.headers || {});
    
    // Add CSRF token
    headers.set('X-CSRF-TOKEN', getCsrfToken());
    headers.set('Content-Type', 'application/json');
    headers.set('Accept', 'application/json');
    
    const requestOptions: RequestInit = {
        ...options,
        headers
    };
    
    try {
        const response = await fetch(url, requestOptions);
        
        // If we get 419 (CSRF token mismatch), try to refresh token and retry
        if (response.status === 419) {
            console.log('CSRF token expired, refreshing...');
            
            try {
                const newToken = await refreshCsrfToken();
                headers.set('X-CSRF-TOKEN', newToken);
                
                // Retry the request with new token
                const retryResponse = await fetch(url, {
                    ...requestOptions,
                    headers
                });
                
                return retryResponse;
            } catch (refreshError) {
                console.error('Failed to refresh CSRF token:', refreshError);
                throw new Error('CSRF token expired and refresh failed. Please reload the page.');
            }
        }
        
        return response;
    } catch (error) {
        console.error('API request failed:', error);
        throw error;
    }
};

/**
 * Complete API request with automatic CSRF handling and safe JSON parsing
 */
export const apiRequest = async (url: string, options: RequestInit = {}): Promise<any> => {
    const response = await makeApiRequest(url, options);
    return await safeJsonParse(response);
};
/* ═══════════════════════════════════════════════════════════════════════════
   CWST FREE GIFTS - ADMIN JAVASCRIPT
   ═══════════════════════════════════════════════════════════════════════════ */

// This file is intentionally minimal to reduce complexity
// Most functionality is handled inline in the admin page for simplicity

document.addEventListener('DOMContentLoaded', function() {
    console.log('CWST Free Gifts Admin JS loaded successfully');
    
    // Basic validation helper
    window.cwstValidateForm = function() {
        var title = document.getElementById('cwst-gift-title');
        var gifts = document.querySelectorAll('#cwst-selected-gifts .cwst-selected-item');
        var targets = document.querySelectorAll('#cwst-selected-targets .cwst-selected-item');
        
        if (!title || title.value.trim() === '') {
            alert('Please enter a gift title.');
            return false;
        }
        
        if (gifts.length === 0) {
            alert('Please select at least one gift product.');
            return false;
        }
        
        if (targets.length === 0) {
            alert('Please select at least one target.');
            return false;
        }
        
        return true;
    };
});

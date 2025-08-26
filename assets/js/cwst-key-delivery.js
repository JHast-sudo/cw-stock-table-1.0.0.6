// File: assets/js/cwst-key-delivery.js
jQuery(function($){
  // Debug logging removed to reduce console noise

  // Helper function to format keys as numbered list
  // Only adds numbering when there are multiple keys
  function formatKeysAsNumberedList(keys) {
    if (!keys || keys.length === 0) {
      return [];
    }
    
    // Handle both array and string inputs
    let keysArray;
    if (Array.isArray(keys)) {
      keysArray = keys;
    } else {
      // Check for comma-separated (bundle) or newline-separated keys
      if (keys.includes(',') && !keys.includes('\n')) {
        keysArray = keys.split(',').map(key => key.trim());
      } else {
        keysArray = keys.split('\n').map(key => key.trim()).filter(key => key.length > 0);
      }
    }
    
    // If only one key, return it without numbering
    if (keysArray.length === 1) {
      return keysArray;
    }
    
    // Multiple keys - add compact numbering for modal display
    return keysArray.map((key, index) => `${index + 1}: ${key}`);
  }

  const ajaxUrl    = cwstKeyDelivery.ajax_url;
  const nonce      = cwstKeyDelivery.nonce;
  const orderId    = cwstKeyDelivery.order_id;
  const maxTrials  = 15;
  const trialDelay = 2000; // 2 seconds

  let trials = 0;

  function showSpinner() {
    // Spinner display logic without debug noise
    const tpl = `
      <div class="cwst-modal-overlay" id="cwst-modal">
        <div class="cwst-modal-body" style="text-align:center; background: white; padding: 30px; border-radius: 10px;">
          <div style="width: 40px; height: 40px; border: 4px solid #f3f3f3; border-top: 4px solid #3498db; border-radius: 50%; margin: 0 auto 20px; animation: spin 1s linear infinite;"></div>
          <h3>Processing your order…</h3>
          <p id="cwst-modal-log">We have begun processing your order and preparing your license keys.</p>
        </div>
      </div>
      <style>
      @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
      }
      </style>`;
    $('body').append(tpl);
  }

  function pollForKeys() {
    // Polling for keys without excessive debug logging
    $.post( ajaxUrl, {
      action:   'cwst_check_keys',
      nonce:    nonce,
      order_id: orderId
    })
    .done(function(res){
      // Debug logging removed - only keeping critical error handling
      
      if ( ! res.success ) {
        console.warn('cwst_key_delivery: server returned error', res.data);
        return handleFallback(`Error: ${res.data||'unknown'}`);
      }

      const { status, items } = res.data;
      
      // Handle successful key delivery
      if ( status === 'completed' && items.length > 0 ) {
        return renderKeys(items);
      }
      
      // Handle definitive failure statuses - stop polling
      if ( status === 'failed' ) {
        return handleFallback('Your order is undergoing final processing and will be delivered soon. Thank you for your patience!');
      }
      
      if ( status === 'on-hold' ) {
        return handleFallback('Your order is undergoing final processing and will be delivered soon. Thank you for your patience!');
      }
      
      if ( status === 'cancelled' ) {
        return handleFallback('Your order is undergoing final processing and will be delivered soon. Thank you for your patience!');
      }

      // For other statuses (processing, pending, etc.) or completed without keys, continue polling
      if ( trials++ < maxTrials ) {
        let statusMsg = '';
        if ( status === 'completed' && items.length === 0 ) {
          statusMsg = 'Keys are being prepared for delivery';
        } else if ( status === 'processing' ) {
          statusMsg = 'Order is being finalized';
        } else {
          statusMsg = 'Order is being processed';
        }
        
        $('#cwst-modal-log').text(
          `${statusMsg}. Checking again… (${trials}/${maxTrials})`
        );
        return setTimeout(pollForKeys, trialDelay);
      }
      
      // Max trials reached
      return handleFallback('Your order is undergoing final processing and will be delivered soon. Thank you for your patience!');
    })
    .fail(function(xhr){
      console.error('cwst_key_delivery: AJAX failed', xhr.status, xhr.statusText);
      if ( trials++ < maxTrials ) {
        $('#cwst-modal-log').text(
          `Finalizing your order. Please wait… (${trials}/${maxTrials})`
        );
        return setTimeout(pollForKeys, trialDelay);
      }
      handleFallback();
    });
  }

  function renderKeys(items) {
    // Debug logging removed to reduce console noise
    
    // DON'T remove spinner yet - keep it visible until final modal is ready

    // Get selected modal design from WordPress options
    const selectedDesign = cwstKeyDelivery.modal_design || 'retro';
    
    // Modal template preparation without debug noise
    
    if (cwstKeyDelivery.modal_templates && cwstKeyDelivery.modal_templates[selectedDesign]) {
        // Use the new modal system without debug noise
        renderModalTemplate(items, selectedDesign);
        return;
    }
    
    // Fallback to old modal system if templates not available
    // Immediate smooth transition for old modal system too
    $('#cwst-modal').remove();
    
    let html = `
      <div class="cwst-modal-overlay" id="cwst-modal">
        <div class="cwst-modal-body">
          <h2>Your License Keys Are Here!</h2>
    `;

    items.forEach(item => {
      html += `
        <div class="cwst-key-item" style="margin-bottom:20px;">
          ${ item.image
              ? `<img src="${item.image}" style="width:80px;margin-right:10px;float:left;border-radius:4px;">`
              : ''
          }
          <div style="overflow:hidden;">
            <h3 style="margin:0 0 10px;">${item.title}</h3>
      `;
      
      // Apply formatting to keys - numbered for bundles, normal for single keys
      const formattedKeys = formatKeysAsNumberedList(item.keys);
      
      formattedKeys.forEach(key => {
        html += `
          <div style="display:flex;align-items:center;margin-bottom:8px;">
            <code style="flex:1;padding:6px;border:1px solid #eee;border-radius:4px;background:#fafafa;">
              ${key}
            </code>
            <button class="copy-btn" style="margin-left:8px;">Copy</button>
          </div>`;
      });
      html += `</div><div style="clear:both;"></div></div>`;
    });

    html += `
          <p style="margin-top:1em;">You may close this window or continue shopping.</p>
          <button class="copy-btn" id="cwst-modal-close">Close</button>
        </div>
      </div>
    `;
    $('body').append(html);
  }
  
  function renderModalTemplate(items, selectedDesign) {
    // Debug logging removed to reduce console noise
    
    // Get the first item for main display
    const firstItem = items[0];
    if (!firstItem) return;
    
    // Prepare data for template
    const modalData = {
      product_name: firstItem.title,
      product_image: firstItem.image || '',
      activation_key: formatKeysAsNumberedList(firstItem.keys).join('\n'),
      customer_email: cwstKeyDelivery.customer_email || '',
      product_id: firstItem.product_id || 0 // Add product ID for instructions mapping
    };
    
    // Create a temporary container to hold the new modal while AJAX loads
    const tempContainer = $('<div>').hide();
    $('body').append(tempContainer);
    
    // Request the modal template from server
    $.post(cwstKeyDelivery.ajax_url, {
      action: 'cwst_render_modal',
      nonce: cwstKeyDelivery.nonce,
      design: selectedDesign,
      data: modalData
    })
    .done(function(response) {
      // Debug logging removed to reduce console noise
      if (response.success) {
        // Add final modal to temp container first
        tempContainer.html(response.data.html);
        // Now do instant swap: remove spinner, show final modal
        $('#cwst-modal').remove();
        tempContainer.children().appendTo('body');
        tempContainer.remove();
      } else {
        console.error('cwst_key_delivery: Failed to load modal template:', response.data);
        tempContainer.remove();
        // Fallback to basic modal
        renderBasicModal(items);
      }
    })
    .fail(function(xhr, status, error) {
      console.error('cwst_key_delivery: AJAX failed for modal template:', status, error);
      console.error('cwst_key_delivery: XHR response:', xhr.responseText);
      tempContainer.remove();
      // Fallback to basic modal  
      renderBasicModal(items);
    });
  }
  
  function renderBasicModal(items) {
    // Fallback basic modal implementation
    // Immediate transition: remove spinner and add basic modal
    $('#cwst-modal').remove();
    
    const firstItem = items[0];
    const html = `
      <div class="cwst-modal-overlay" id="cwst-modal-overlay">
        <div style="background: white; padding: 30px; border-radius: 10px; max-width: 500px; text-align: center;">
          <h2>🎮 Success!</h2>
          <p>Your game key for <strong>${firstItem.title}</strong>:</p>
          <div style="background: #f0f0f0; padding: 15px; margin: 20px 0; font-family: monospace; border-radius: 5px;">
            ${formatKeysAsNumberedList(firstItem.keys).join('<br>')}
          </div>
          <button onclick="document.getElementById('cwst-modal-overlay').remove()">Close</button>
        </div>
      </div>
    `;
    $('body').append(html);
  }

  function handleFallback(msg) {
    console.warn('cwst_key_delivery: handleFallback()', msg);
    
    const defaultMsg = 'Your order is confirmed and will be delivered soon. Thank you for your purchase!';
    
    $('#cwst-modal').remove();
    
    $('body').append(`
      <div class="cwst-modal-overlay" id="cwst-modal">
        <div class="cwst-modal-body" style="text-align:center;">
          <h3>Order Confirmed!</h3>
          <p>${msg || defaultMsg}</p>
          <button class="copy-btn" id="cwst-modal-close">Close</button>
        </div>
      </div>
    `);
  }

  $('body').on('click', '.copy-btn', function(e){
    e.preventDefault();
    const $btn = $(this);
    const code = $btn.siblings('code').text() || '';
    if ( code ) {
      navigator.clipboard.writeText(code).then(() => {
        // Code copied without debug noise
        $btn.text('Copied!').prop('disabled', true);
      });
    }
  });

  $('body').on('click', '#cwst-modal-close', function(e){
    // Modal closed via close button
    $('#cwst-modal').remove();
  });

  // Enhanced initialization with post-checkout delay
  function initializeKeyDelivery() {
    // Initializing key delivery system after page load
    showSpinner();
    pollForKeys();
  }
  
  // Wait for page to fully complete before starting modal system
  // This ensures checkout completion isn't slowed by modal initialization
  if (document.readyState === 'complete') {
    // Page already loaded, start immediately
    initializeKeyDelivery();
  } else {
    // Wait for complete page load, then add small delay for checkout finalization
    window.addEventListener('load', function() {
      // Page load complete, starting modal system in 500ms
      setTimeout(initializeKeyDelivery, 500);
    });
  }
});

// Global function to handle instructions link clicking
function cwstOpenInstructions(productId) {
  if (!productId) {
    return;
  }
  
  // Make AJAX call to get instructions URL for this product
  jQuery.post(cwstKeyDelivery.ajax_url, {
    action: 'cwst_get_instructions_url',
    nonce: cwstKeyDelivery.instructions_nonce,
    product_id: productId
  })
  .done(function(response) {
    if (response.success && response.data.url) {
      // Open the instructions page in a new tab
      window.open(response.data.url, '_blank');
    } else {
      alert('Download instructions are not currently available for this product. Please contact support if you need assistance.');
    }
  })
  .fail(function() {
    alert('Unable to load download instructions. Please try again or contact support.');
  });
}
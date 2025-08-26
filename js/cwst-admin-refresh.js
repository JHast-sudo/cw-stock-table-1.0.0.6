jQuery(function($) {
    
    class CWSTRefresher {
        constructor() {
            this.startTime = null;
            this.processed = 0;
            this.total = 0;
            this.updated = 0;
            this.batch = cwstAJAX.batch_size;
            this.attempts = 0;
            this.maxBatches = 100;
            this.currentMode = null;
            this.currentPage = 0; // ✅ New: track current pagination page
            this.totalPages = 1;  // ✅ New: track total pages
            this.productsPerPage = 1000; // ✅ New: products per page limit
            this.globalProcessed = 0; // ✅ New: track total processed across all pages
            this.globalUpdated = 0;   // ✅ New: track total updated across all pages
            this.globalStartTime = null; // ✅ New: track overall operation start time
            this.isRunning = false; // ✅ New: track if refresh is currently running
            this.shouldStop = false; // ✅ New: flag to stop processing
            
            this.modes = {
                'stock_prices': {
                    action: 'cwst_refresh_products',
                    buttonId: '#cwst_refresh_price_stock',
                    title: 'Refreshing Stock & Prices',
                    description: 'Updating existing associations with latest data...'
                },
                'associations': {
                    action: 'cwst_refresh_associations',
                    buttonId: '#cwst_refresh_associations', 
                    title: 'Refreshing All Associations',
                    description: 'Processing all products and associations...'
                }
            };
            
            this.init();
        }
        
        init() {
            // Use setTimeout to ensure DOM elements are fully rendered
            setTimeout(() => {
                this.createProgressContainer();
                this.createPaginationControls();
                this.bindButtons();
            }, 100);
        }
        
        createProgressContainer() {
            // Create progress container after any refresh button
            const $firstButton = $('#cwst_refresh_price_stock, #cwst_refresh_associations').first();
            if ($firstButton.length && !$('#cwst-progress').length) {
                $firstButton.after(
                    '<div id="cwst-progress" style="margin:1em 0;display:none;padding:15px;background:#fff;border:1px solid #ccd0d4;border-radius:4px;">' +
                        '<div style="margin-bottom:10px;"><strong>Refresh Progress</strong></div>' +
                        '<div id="cwst-bar" style="width:0;height:20px;background:#007cba;border-radius:3px;margin-bottom:10px;"></div>' +
                        '<p id="cwst-log" style="margin:10px 0;"></p>' +
                        '<div id="cwst-controls" style="margin-top:15px;text-align:center;">' +
                            '<button type="button" id="cwst-stop-btn" style="background:#dc3232!important;color:white!important;border:none!important;padding:12px 24px!important;border-radius:4px!important;cursor:pointer!important;font-weight:bold!important;box-shadow:0 2px 4px rgba(0,0,0,0.3)!important;font-size:14px!important;display:inline-block!important;z-index:9999!important;position:relative!important;">■ Stop Process</button>' +
                        '</div>' +
                    '</div>'
                );
                
                // Also bind the stop button immediately after creation
                $(document).on('click', '#cwst-stop-btn', (e) => {
                    e.preventDefault();
                    this.stopProcess();
                });
            }
        }
        
        // ✅ New: Create pagination controls - moved to after refresh buttons with better styling
        createPaginationControls() {
            // Remove any existing pagination controls first
            $('#cwst-pagination').remove();
            
            // Wait for refresh buttons to be available and insert after them
            const $refreshContainer = $('#cwst_refresh_price_stock').closest('div');
            if ($refreshContainer.length) {
                $refreshContainer.after(
                    '<div id="cwst-pagination" style="margin:15px 0;padding:15px;background:linear-gradient(135deg, #f1f3f4 0%, #e8eaed 100%);border:1px solid #dadce0;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.1);">' +
                        '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:15px;">' +
                            '<div style="display:flex;align-items:center;gap:10px;">' +
                                '<span style="font-weight:600;color:#1a73e8;font-size:14px;">� Manual Refresh Pagination</span>' +
                                '<span id="cwst-page-info" style="color:#5f6368;font-size:13px;padding:4px 8px;background:#fff;border-radius:4px;border:1px solid #e0e0e0;">Ready to scan inventory...</span>' +
                            '</div>' +
                            '<div style="display:flex;gap:8px;">' +
                                '<button type="button" id="cwst-prev-page" disabled style="background:#1a73e8;color:white;border:none;padding:6px 12px;border-radius:4px;font-size:12px;cursor:pointer;transition:all 0.2s;box-shadow:0 1px 2px rgba(0,0,0,0.1);">← Previous 1000</button>' +
                                '<button type="button" id="cwst-next-page" disabled style="background:#1a73e8;color:white;border:none;padding:6px 12px;border-radius:4px;font-size:12px;cursor:pointer;transition:all 0.2s;box-shadow:0 1px 2px rgba(0,0,0,0.1);">Next 1000 →</button>' +
                                '<button type="button" id="cwst-reset-page" style="background:#34a853;color:white;border:none;padding:6px 12px;border-radius:4px;font-size:12px;cursor:pointer;transition:all 0.2s;box-shadow:0 1px 2px rgba(0,0,0,0.1);">Reset to Page 1</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>'
                );
                
                // Add hover effects via CSS - ensure they apply immediately
                if (!$('#cwst-pagination-styles').length) {
                    $('<style id="cwst-pagination-styles">').prop('type', 'text/css').html(`
                        #cwst-pagination button:not([disabled]):hover {
                            transform: translateY(-1px) !important;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.2) !important;
                        }
                        #cwst-pagination button[disabled] {
                            background: #dadce0 !important;
                            color: #9aa0a6 !important;
                            cursor: not-allowed !important;
                            transform: none !important;
                        }
                    `).appendTo('head');
                }
            }
        }
        
        bindButtons() {
            // Bind Stock & Prices button
            $('#cwst_refresh_price_stock').on('click', (e) => {
                e.preventDefault();
                this.startRefresh('stock_prices');
            });
            
            // Bind Associations button (if it exists)
            $('#cwst_refresh_associations').on('click', (e) => {
                e.preventDefault(); 
                this.startRefresh('associations');
            });
            
            // ✅ New: Bind pagination buttons
            $('#cwst-prev-page').on('click', (e) => {
                e.preventDefault();
                if (this.currentPage > 0) {
                    this.currentPage--;
                    this.updatePaginationInfo();
                }
            });
            
            $('#cwst-next-page').on('click', (e) => {
                e.preventDefault();
                if (this.currentPage < this.totalPages - 1) {
                    this.currentPage++;
                    this.updatePaginationInfo();
                }
            });
            
            $('#cwst-reset-page').on('click', (e) => {
                e.preventDefault();
                this.currentPage = 0;
                this.globalProcessed = 0; // ✅ Reset global counters when resetting
                this.globalUpdated = 0;
                this.updatePaginationInfo();
            });
            
            // ✅ New: Bind stop button using event delegation (for dynamically created buttons)
            $(document).on('click', '#cwst-stop-btn', (e) => {
                e.preventDefault();
                this.stopProcess();
            });
        }
        
        // ✅ New: Stop process method
        stopProcess() {
            this.shouldStop = true;
            this.isRunning = false;
            this.updateLog('🛑 Process stopped by user. Current progress saved.');
            
            // Hide progress after a short delay
            setTimeout(() => {
                $('#cwst-progress').hide();
            }, 3000);
        }
        
        // ✅ New: Update pagination display
        updatePaginationInfo() {
            const startProduct = (this.currentPage * this.productsPerPage) + 1;
            const endProduct = Math.min((this.currentPage + 1) * this.productsPerPage, this.total || 0);
            
            if (this.total > 0) {
                $('#cwst-page-info').html(
                    `Page ${this.currentPage + 1} of ${this.totalPages} ` +
                    `(Products ${startProduct}-${endProduct} of ${this.total})`
                );
            } else {
                $('#cwst-page-info').text('Ready to scan inventory...');
            }
            
            // Enable/disable pagination buttons
            $('#cwst-prev-page').prop('disabled', this.currentPage === 0);
            $('#cwst-next-page').prop('disabled', this.currentPage >= this.totalPages - 1);
        }
        
        startRefresh(mode) {
            if (!this.modes[mode]) {
                console.error('Unknown refresh mode:', mode);
                return;
            }
            
            // ✅ Prevent starting if already running
            if (this.isRunning) {
                this.updateLog('Refresh already in progress. Please wait or stop current process.');
                return;
            }
            
            this.currentMode = mode;
            this.isRunning = true;
            this.shouldStop = false;
            
            // ✅ Only reset global counters when starting fresh (page 0)
            if (this.currentPage === 0) {
                this.globalStartTime = Date.now();
                this.globalProcessed = 0;
                this.globalUpdated = 0;
            }
            
            this.resetCounters();
            this.showProgress();
            this.updateLog(this.modes[mode].description + ` (Starting from Page ${this.currentPage + 1})`);
            this.runBatch();
        }
        
        resetCounters() {
            this.startTime = Date.now();
            this.processed = this.updated = this.attempts = 0;
            // Don't reset total here - we'll get it from first response
            // Don't reset currentPage unless explicitly starting fresh
        }
        
        showProgress() {
            $('#cwst-progress').show();
            $('#cwst-bar').css('width', '0%');
            $('#cwst-log').text('');
        }
        
        updateLog(message) {
            $('#cwst-log').text(message);
        }
        
        formatDuration(ms) {
            const sec = Math.floor(ms/1000);
            const min = Math.floor(sec/60);
            const rem = sec%60;
            return `${min}:${rem.toString().padStart(2,'0')}`;
        }
        
        runBatch() {
            // ✅ Check stop flag first
            if (this.shouldStop) {
                this.isRunning = false;
                this.updateLog('🛑 Process stopped by user');
                return;
            }
            
            this.attempts++;
            
            // ✅ Time-based circuit breaker - prevent infinite loops
            const maxRunTime = 10 * 60 * 1000; // 10 minutes max
            if (Date.now() - this.startTime > maxRunTime) {
                this.updateLog('⏰ Timeout: Process exceeded 10 minutes - stopping for safety');
                this.isRunning = false;
                return;
            }
            
            if (this.attempts > this.maxBatches) {
                this.updateLog(`🔒 Aborting after ${this.attempts} attempts (max ${this.maxBatches}).`);
                this.isRunning = false;
                return;
            }
            
            const config = this.modes[this.currentMode];
            
            // ✅ Include pagination in request
            $.post(cwstAJAX.ajax_url, {
                action: config.action,
                mode: this.currentMode,
                nonce: cwstAJAX.nonce,
                offset: this.processed,
                batch: this.batch,
                page: this.currentPage // ✅ New: include current page
            })
            .done((res) => this.handleSuccess(res))
            .fail((xhr) => this.handleError(xhr));
        }
        
        handleSuccess(res) {
            if (!res.success) {
                this.updateLog('❌ Error during sync: ' + (res.data || 'unknown'));
                this.isRunning = false;
                return;
            }
            
            // ✅ Check stop flag before continuing
            if (this.shouldStop) {
                this.isRunning = false;
                this.updateLog('🛑 Process stopped by user');
                return;
            }
            
            // ✅ Update pagination info from response
            if (res.data.total !== undefined) {
                this.total = res.data.total;
                this.totalPages = res.data.total_pages || Math.ceil(this.total / this.productsPerPage);
                this.updatePaginationInfo();
            }
            
            // if we get zero processed, bail out
            if (res.data.done === 0 && res.data.updated === 0) {
                this.updateLog('⚠️ No items processed in this batch—aborting.');
                this.isRunning = false;
                return;
            }
            
            this.processed += res.data.done;
            this.updated += res.data.updated;
            
            // ✅ Update global counters
            this.globalProcessed += res.data.done;
            this.globalUpdated += res.data.updated;
            
            // ✅ Calculate progress within current page and overall progress
            const pageProducts = res.data.page_products || this.productsPerPage;
            const pagePct = Math.min(100, Math.round((this.processed / pageProducts) * 100));
            const overallPct = Math.min(100, Math.round((this.globalProcessed / this.total) * 100));
            const duration = this.formatDuration(Date.now() - this.startTime);
            const totalDuration = this.formatDuration(Date.now() - this.globalStartTime);
            
            $('#cwst-bar').css('width', overallPct + '%'); // Show overall progress in bar
            this.updateLog(
                `Page ${this.currentPage + 1}/${this.totalPages}: ${this.processed}/${pageProducts} ` +
                `| Overall: ${this.globalProcessed}/${this.total} (${overallPct}%) ` +
                `| ${this.globalUpdated} updates | ${totalDuration}`
            );
            
            // ✅ Check if current page is complete
            if (this.processed < pageProducts) {
                this.runBatch();
            } else {
                // ✅ Page complete - check for auto-continue
                const hasNextPage = res.data.has_next_page;
                if (hasNextPage && !this.shouldStop) {
                    $('#cwst-log').append(' — ✔️ Page Complete! Auto-continuing to next 1000...');
                    
                    // ✅ AUTO-CONTINUE: Move to next page and restart processing
                    setTimeout(() => {
                        if (!this.shouldStop) { // Double-check stop flag
                            this.currentPage++;
                            this.updatePaginationInfo();
                            this.resetCounters(); // Reset for next page
                            this.updateLog(`Starting Page ${this.currentPage + 1} automatically...`);
                            this.runBatch(); // Start processing next page
                        }
                    }, 1000); // 1 second delay for user to see completion message
                    
                } else {
                    $('#cwst-log').append(' — ✔️ All products processed! Refresh complete.');
                    this.isRunning = false;
                    
                    setTimeout(() => {
                        // Auto-reload to show updated data
                        if (!this.shouldStop) {
                            location.reload();
                        }
                    }, 3000);
                }
            }
        }
        
        handleError(xhr) {
            this.updateLog(`❌ AJAX error (${xhr.status}): ${xhr.statusText}`);
            this.isRunning = false;
        }
    }
    
    // Initialize the refresher and expose it globally
    $(document).ready(function() {
        window.cwstRefresher = new CWSTRefresher();
    });
});
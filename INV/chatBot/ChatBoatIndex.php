<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoLogue Chat Interface</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.2.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    :root {
        --primary-blue: #4a90e2;
        --light-gray: #f8f9fa;
        --medium-gray: #6c757d;
        --border-color: #dee2e6;
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background-color: #f5f7fa;
    }

    .main-container {
        height: 100vh;
        overflow: hidden;
    }

    /* Chat Log Sidebar */
    .chat-log {
        background: white;
        border-right: 1px solid var(--border-color);
        height: 100vh;
        overflow-y: auto;
        padding: 0;
    }

    .chat-log-header {
        padding: 20px;
        border-bottom: 1px solid var(--border-color);
        background: white;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .chat-log-title {
        font-weight: 600;
        font-size: 18px;
        color: #2c3e50;
        margin-bottom: 15px;
    }

    .search-box {
        position: relative;
    }

    .search-box input {
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 8px 12px 8px 35px;
        width: 100%;
        font-size: 14px;
    }

    .search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--medium-gray);
    }

    .chat-item {
        padding: 12px 20px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .chat-item:hover {
        background-color: #f8f9fa;
    }

    .chat-item.active {
        background-color: #e3f2fd;
        border-right: 3px solid var(--primary-blue);
    }

    .chat-item-title {
        font-weight: 600;
        font-size: 14px;
        color: #2c3e50;
        margin-bottom: 4px;
    }

    .chat-item-time {
        font-size: 12px;
        color: var(--medium-gray);
        float: right;
    }

    .chat-item-description {
        font-size: 13px;
        color: var(--medium-gray);
        line-height: 1.4;
    }

    /* Main Chat Area */
    .chat-area {
        background: white;
        height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .chat-area-header {
        padding: 20px;
        border-bottom: 1px solid var(--border-color);
        background: white;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .chat-area-title {
        font-weight: 600;
        font-size: 18px;
        color: #2c3e50;
        margin: 0;
    }

    .chat-header {
        /* padding: 20px; */
        /* border-bottom: 1px solid var(--border-color); */
        background: white;
        text-align: center;
        margin-top: 25px;
    }

    .chat-title {
        font-size: 27px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 10px;
    }

    .chat-subtitle {
        color: var(--medium-gray);
        font-size: 16px;
    }

    .chat-content {
        /* flex: 1; */
        /* padding: 30px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center; */

        padding: 30px;
        /* overflow-y: auto; */
        /* Remove or comment this line */
        overflow-y: visible;
        /* Add this line */
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }

    .action-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 30px;
        max-width: 600px;
        width: 100%;
    }

    .action-card {
        background: white;
        border: 2px solid #f0f0f0;
        border-radius: 8px;
        padding: 10px 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        height: 60px;
        min-height: 60px;
    }

    .action-card:hover {
        border-color: var(--primary-blue);
        box-shadow: 0 4px 12px rgba(74, 144, 226, 0.15);
        transform: translateY(-2px);
    }

    .action-icon {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: white;
        flex-shrink: 0;
    }

    .action-icon.check {
        background: #28a745;
    }

    .action-icon.track {
        background: #17a2b8;
    }

    .action-icon.generate {
        background: #ffc107;
        color: #333;
    }

    .action-icon.report {
        background: #6f42c1;
    }

    .action-content h6 {
        margin: 0;
        font-weight: 600;
        color: #2c3e50;
        font-size: 14px;
    }

    .action-plus {
        margin-left: auto;
        color: var(--medium-gray);
        font-size: 16px;
        flex-shrink: 0;
    }

    .chat-input-area {
        padding: 20px;
        border-top: 1px solid var(--border-color);
        background: white;
        margin-top: 150px;
    }

    .chat-input-container {
        position: relative;
    }

    .chat-input {
        width: 100%;
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 12px 50px 12px 15px;
        font-size: 14px;
        resize: none;
    }

    .send-btn {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--primary-blue);
        border: none;
        border-radius: 8px;
        width: 35px;
        height: 35px;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    /* Quick Responses Sidebar */
    .quick-responses {
        background: white;
        border-left: 1px solid var(--border-color);
        height: 100vh;
        overflow-y: auto;
        padding: 0;
    }

    .quick-responses-header {
        padding: 20px;
        border-bottom: 1px solid var(--border-color);
        background: white;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .quick-responses-title {
        font-weight: 600;
        font-size: 16px;
        color: #2c3e50;
    }

    .quick-response-item {
        padding: 15px 20px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .quick-response-item:hover {
        background-color: #f8f9fa;
    }

    .quick-response-text {
        font-size: 14px;
        color: #2c3e50;
        line-height: 1.4;
    }

    @media (max-width: 991px) {
        .main-container {
            height: auto;
        }

        .chat-log,
        .chat-area,
        .quick-responses {
            height: auto;
            min-height: 300px;
            display: block !important;
        }

        .chat-log {
            border-right: none;
            border-bottom: 1px solid var(--border-color);
        }

        .quick-responses {
            border-left: none;
            border-top: 1px solid var(--border-color);
        }

        .action-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .mobile-section {
            border-bottom: 1px solid var(--border-color);
        }

        .mobile-section:last-child {
            border-bottom: none;
        }

        .chat-content {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px;
        }

        .chat-area-header {
            text-align: center;
            padding: 15px;
        }

        .chat-area-title {
            font-size: 16px;
        }

        .chat-title {
            font-size: 24px;
        }

        .action-card {
            max-width: 300px;
            width: 100%;
            height: 60px;
            min-height: 60px;
            padding: 8px 12px;
            gap: 8px;
        }

        .action-icon {
            width: 26px;
            height: 26px;
            font-size: 12px;
        }

        .action-content h6 {
            font-size: 12px;
        }

        .action-plus {
            font-size: 14px;
        }
    }
    </style>
</head>

<body>
    <div class="container-fluid main-container">
        <div class="row h-100">
            <!-- Chat Log Sidebar - 20% width -->
            <div class="col-xl-2 col-lg-3 col-md-12 chat-log mobile-section">
                <div class="chat-log-header">
                    <h3 class="chat-log-title">Chat Log</h3>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" placeholder="Search">
                    </div>
                </div>

                <div class="chat-items">
                    <div class="chat-item active">
                        <div class="chat-item-time">2:45 pm</div>
                        <div class="chat-item-title">Stock Check - Item #A1023</div>
                        <div class="chat-item-description">How many units of Item #A1023 are in stock?</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">1:15 pm</div>
                        <div class="chat-item-title">Incoming Shipment - Order #78910</div>
                        <div class="chat-item-description">When is Order #78910 expected to arrive?</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">12:42 pm</div>
                        <div class="chat-item-title">Generate Label - Item #B567</div>
                        <div class="chat-item-description">Create a shipping label for Item #B567.</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">10:03 am</div>
                        <div class="chat-item-title">Variance Report - Weekly Summary</div>
                        <div class="chat-item-description">Show me the inventory variance report for last week.</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">9:45 am</div>
                        <div class="chat-item-title">Damaged Goods Adjustment - Item #C900</div>
                        <div class="chat-item-description">Adjust inventory for 5 damaged units of Item #C900</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">8:10 pm</div>
                        <div class="chat-item-title">Reorder Status - Item #Z411</div>
                        <div class="chat-item-description">Is Item #Z411 below reorder threshold?</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">2:59 pm</div>
                        <div class="chat-item-title">Outgoing Confirmation - PO #3035</div>
                        <div class="chat-item-description">Has Purchase Order #3035 been shipped?</div>
                    </div>

                    <div class="chat-item">
                        <div class="chat-item-time">11:12 am</div>
                        <div class="chat-item-title">Cycle Count Details - Zone A</div>
                        <div class="chat-item-description">Provide the last cycle count result for Zone A</div>
                    </div>
                </div>
            </div>

            <!-- Main Chat Area - 60% width -->
            <div class="col-xl-8 col-lg-6 col-md-12 chat-area mobile-section">
                <div class="chat-area-header">
                    <h3 class="chat-area-title">AI Chat</h3>
                </div>

                <div class="chat-header">
                    <h3 class="chat-title">Welcome to AutoLogue</h3>
                    <p class="chat-subtitle">Get started by AutoLogue a task & Chat can do the rest. Not sure where to
                        start?</p>
                </div>

                <div class="chat-content">
                    <div class="action-grid">
                        <div class="action-card" onclick="handleAction('check-stock')">
                            <div class="action-icon check">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <div class="action-content">
                                <h6>Check Stock</h6>
                            </div>
                            <div class="action-plus">+</div>
                        </div>

                        <div class="action-card" onclick="handleAction('track-incoming')">
                            <div class="action-icon track">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="action-content">
                                <h6>Track Incoming</h6>
                            </div>
                            <div class="action-plus">+</div>
                        </div>

                        <div class="action-card" onclick="handleAction('generate-label')">
                            <div class="action-icon generate">
                                <i class="fas fa-tags"></i>
                            </div>
                            <div class="action-content">
                                <h6>Generate Label</h6>
                            </div>
                            <div class="action-plus">+</div>
                        </div>

                        <div class="action-card" onclick="handleAction('run-report')">
                            <div class="action-icon report">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="action-content">
                                <h6>Run Report</h6>
                            </div>
                            <div class="action-plus">+</div>
                        </div>
                    </div>
                </div>

                <div class="chat-input-area">
                    <div class="chat-input-container">
                        <textarea class="chat-input" placeholder="Enter your text" rows="1" id="chatInput"></textarea>
                        <button class="send-btn" onclick="sendMessage()">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Quick Responses Sidebar - 20% width -->
            <div class="col-xl-2 col-lg-3 col-md-12 quick-responses mobile-section">
                <div class="quick-responses-header">
                    <h4 class="quick-responses-title">Quick Responses</h4>
                </div>

                <div class="quick-response-items">
                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">How many units are in stock for Item #A1023?</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">What's the status of incoming shipment Order #78910?</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">Generate a label for Item #B567.</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">Show today's outgoing shipments.</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">List items below reorder level.</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">Adjust inventory for damaged Item #C900.</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">What were the inventory variances last week?</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">Print barcode for Item #D432.</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">How many items were received today?</div>
                    </div>

                    <div class="quick-response-item" onclick="insertQuickResponse(this)">
                        <div class="quick-response-text">Has Purchase Order #3035 been dispatched?</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.2.3/js/bootstrap.bundle.min.js"></script>
    <script>
    // Auto-resize textarea
    const chatInput = document.getElementById('chatInput');
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });

    // Handle action card clicks
    function handleAction(action) {
        const actionTexts = {
            'check-stock': 'Check stock levels for item',
            'track-incoming': 'Track incoming shipment',
            'generate-label': 'Generate shipping label',
            'run-report': 'Run inventory report'
        };

        chatInput.value = actionTexts[action];
        chatInput.focus();
    }

    // Insert quick response text
    function insertQuickResponse(element) {
        const text = element.querySelector('.quick-response-text').textContent;
        chatInput.value = text;
        chatInput.focus();
    }

    // Send message function
    function sendMessage() {
        const message = chatInput.value.trim();
        if (message) {
            // Here you would typically send the message to your backend
            console.log('Sending message:', message);

            // Clear input
            chatInput.value = '';
            chatInput.style.height = 'auto';

            // Add visual feedback
            showTypingIndicator();
        }
    }

    // Handle Enter key in textarea
    chatInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Chat item selection
    document.querySelectorAll('.chat-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.chat-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // Show typing indicator (placeholder for actual chat functionality)
    function showTypingIndicator() {
        // This would typically show a typing indicator in the chat
        console.log('Showing typing indicator...');
    }

    // Search functionality
    document.querySelector('.search-box input').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const chatItems = document.querySelectorAll('.chat-item');

        chatItems.forEach(item => {
            const title = item.querySelector('.chat-item-title').textContent.toLowerCase();
            const description = item.querySelector('.chat-item-description').textContent.toLowerCase();

            if (title.includes(searchTerm) || description.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });
    </script>
</body>

</html>
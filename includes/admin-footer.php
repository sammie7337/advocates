                </div>
            </div>
        </main>
    </div>
    
    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>
    
    <script>
        // Sidebar Toggle
        document.querySelector('.sidebar-toggle').addEventListener('click', function() {
            document.querySelector('.admin-sidebar').classList.toggle('collapsed');
            document.querySelector('.admin-main').classList.toggle('expanded');
        });
        
        // Load Notifications
        function loadNotifications() {
            fetch('../api/notifications/list.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('notificationsList');
                    if (data.success && data.data.length > 0) {
                        let html = '';
                        data.data.forEach(notif => {
                            html += `
                                <div class="notification-item ${notif.is_read ? '' : 'unread'}" onclick="markRead(${notif.id})">
                                    <div class="notification-icon ${notif.type}">
                                        <i class="fas fa-${getNotificationIcon(notif.type)}"></i>
                                    </div>
                                    <div class="notification-content">
                                        <h4>${notif.title}</h4>
                                        <p>${notif.message}</p>
                                        <span class="time">${notif.time_ago}</span>
                                    </div>
                                </div>
                            `;
                        });
                        list.innerHTML = html;
                    } else {
                        list.innerHTML = '<div class="empty-state"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>';
                    }
                });
        }
        
        function getNotificationIcon(type) {
            const icons = {
                'appointment': 'calendar-check',
                'case': 'briefcase',
                'review': 'star',
                'message': 'envelope',
                'system': 'cog'
            };
            return icons[type] || 'bell';
        }
        
        function markRead(id) {
            fetch('../api/notifications/mark-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            }).then(() => {
                loadNotifications();
            });
        }
        
        function markAllRead() {
            fetch('../api/notifications/mark-all-read.php', {
                method: 'POST'
            }).then(() => {
                loadNotifications();
            });
        }
        
        // Toggle notifications dropdown
        document.getElementById('notificationsBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('notificationsMenu').classList.toggle('show');
            loadNotifications();
        });
        
        // Close dropdown when clicking outside
        window.addEventListener('click', function(e) {
            if (!e.target.closest('.notifications-dropdown')) {
                document.getElementById('notificationsMenu').classList.remove('show');
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Initialize tooltips
        document.querySelectorAll('[data-toggle="tooltip"]').forEach(el => {
            el.addEventListener('mouseenter', function(e) {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = this.dataset.title || this.dataset.tooltip;
                tooltip.style.position = 'absolute';
                tooltip.style.top = e.pageY - 30 + 'px';
                tooltip.style.left = e.pageX - (tooltip.offsetWidth / 2) + 'px';
                document.body.appendChild(tooltip);
                
                this.addEventListener('mouseleave', function() {
                    tooltip.remove();
                }, { once: true });
            });
        });
    </script>
</body>
</html>
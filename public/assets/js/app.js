/**
 * Modern Dashboard JavaScript
 * Handles interactive features, theme switching, and dynamic content
 */

class EmployeeManagementApp {
    constructor() {
        this.theme = localStorage.getItem('theme') || 'light';
        this.init();
    }

    init() {
        this.setTheme(this.theme);
        this.bindEvents();
        this.loadDashboardStats();
        this.initCharts();
    }

    // Theme Management
    setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        this.theme = theme;
    }

    toggleTheme() {
        const newTheme = this.theme === 'light' ? 'dark' : 'light';
        this.setTheme(newTheme);
    }

    // Event Binding
    bindEvents() {
        // Theme toggle
        const themeToggle = document.querySelector('.theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', () => this.toggleTheme());
        }

        // Mobile sidebar toggle
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }

        // Search functionality
        const searchInput = document.querySelector('#employeeSearch');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => this.searchEmployees(e.target.value));
        }

        // Filter functionality
        const filterSelects = document.querySelectorAll('.filter-select');
        filterSelects.forEach(select => {
            select.addEventListener('change', () => this.filterEmployees());
        });

        // Auto-hide alerts
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.animation = 'slideOutUp 0.3s ease-in';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    }

    // Dashboard Statistics
    async loadDashboardStats() {
        try {
            // This would typically fetch from an API endpoint
            const stats = await this.fetchStats();
            this.updateStatCards(stats);
            this.updateRecentActivity();
        } catch (error) {
            console.error('Error loading dashboard stats:', error);
        }
    }

    fetchStats() {
        // Simulate API call
        return new Promise(resolve => {
            setTimeout(() => {
                resolve({
                    totalEmployees: 156,
                    newThisMonth: 12,
                    departments: 6,
                    avgSalary: 72500,
                    activeUsers: 45,
                    pendingReviews: 8
                });
            }, 500);
        });
    }

    updateStatCards(stats) {
        const statElements = {
            'total-employees': stats.totalEmployees,
            'new-this-month': stats.newThisMonth,
            'departments': stats.departments,
            'avg-salary': this.formatCurrency(stats.avgSalary),
            'active-users': stats.activeUsers,
            'pending-reviews': stats.pendingReviews
        };

        Object.entries(statElements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                this.animateCounter(element, value);
            }
        });
    }

    animateCounter(element, target) {
        const isNumeric = typeof target === 'number';
        const duration = 1000;
        const start = performance.now();
        const startValue = 0;

        const animate = (currentTime) => {
            const elapsed = currentTime - start;
            const progress = Math.min(elapsed / duration, 1);
            const easeOutQuart = 1 - Math.pow(1 - progress, 4);
            
            if (isNumeric) {
                const current = Math.floor(easeOutQuart * target);
                element.textContent = current.toLocaleString();
            } else {
                element.textContent = target;
            }

            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };

        requestAnimationFrame(animate);
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 0
        }).format(amount);
    }

    // Chart Initialization
    initCharts() {
        this.createSalaryChart();
        this.createDepartmentChart();
        this.createHiringTrendChart();
    }

    createSalaryChart() {
        const ctx = document.getElementById('salaryChart');
        if (!ctx) return;

        // Simple chart implementation (you can replace with Chart.js or similar)
        const data = [45000, 55000, 65000, 75000, 85000, 95000, 105000];
        const labels = ['Entry', 'Junior', 'Mid', 'Senior', 'Lead', 'Manager', 'Director'];
        
        this.drawBarChart(ctx, data, labels, 'Salary Distribution');
    }

    createDepartmentChart() {
        const ctx = document.getElementById('departmentChart');
        if (!ctx) return;

        const data = [25, 18, 22, 15, 12, 8];
        const labels = ['IT', 'Sales', 'HR', 'Finance', 'Marketing', 'Operations'];
        
        this.drawPieChart(ctx, data, labels, 'Employees by Department');
    }

    drawBarChart(canvas, data, labels, title) {
        const ctx = canvas.getContext('2d');
        const width = canvas.width = canvas.offsetWidth;
        const height = canvas.height = canvas.offsetHeight;
        
        const padding = 60;
        const chartWidth = width - 2 * padding;
        const chartHeight = height - 2 * padding;
        
        const maxValue = Math.max(...data);
        const barWidth = chartWidth / data.length;
        
        ctx.clearRect(0, 0, width, height);
        
        // Draw bars
        data.forEach((value, index) => {
            const barHeight = (value / maxValue) * chartHeight;
            const x = padding + index * barWidth;
            const y = height - padding - barHeight;
            
            // Create gradient
            const gradient = ctx.createLinearGradient(0, y, 0, y + barHeight);
            gradient.addColorStop(0, '#6366f1');
            gradient.addColorStop(1, '#8b5cf6');
            
            ctx.fillStyle = gradient;
            ctx.fillRect(x + 10, y, barWidth - 20, barHeight);
            
            // Draw labels
            ctx.fillStyle = '#6b7280';
            ctx.font = '12px Arial';
            ctx.textAlign = 'center';
            ctx.fillText(labels[index], x + barWidth / 2, height - padding + 20);
        });
    }

    drawPieChart(canvas, data, labels, title) {
        const ctx = canvas.getContext('2d');
        const width = canvas.width = canvas.offsetWidth;
        const height = canvas.height = canvas.offsetHeight;
        
        const centerX = width / 2;
        const centerY = height / 2;
        const radius = Math.min(width, height) / 3;
        
        const total = data.reduce((sum, value) => sum + value, 0);
        const colors = ['#6366f1', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#3b82f6'];
        
        let currentAngle = 0;
        
        ctx.clearRect(0, 0, width, height);
        
        data.forEach((value, index) => {
            const sliceAngle = (value / total) * 2 * Math.PI;
            
            ctx.beginPath();
            ctx.moveTo(centerX, centerY);
            ctx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
            ctx.closePath();
            
            ctx.fillStyle = colors[index % colors.length];
            ctx.fill();
            
            // Draw labels
            const labelAngle = currentAngle + sliceAngle / 2;
            const labelX = centerX + Math.cos(labelAngle) * (radius + 30);
            const labelY = centerY + Math.sin(labelAngle) * (radius + 30);
            
            ctx.fillStyle = '#6b7280';
            ctx.font = '12px Arial';
            ctx.textAlign = 'center';
            ctx.fillText(`${labels[index]} (${value})`, labelX, labelY);
            
            currentAngle += sliceAngle;
        });
    }

    // Employee Search and Filter
    searchEmployees(query) {
        const rows = document.querySelectorAll('.employee-row');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const matches = text.includes(query.toLowerCase());
            row.style.display = matches ? '' : 'none';
        });
    }

    filterEmployees() {
        const departmentFilter = document.getElementById('departmentFilter')?.value;
        const statusFilter = document.getElementById('statusFilter')?.value;
        const rows = document.querySelectorAll('.employee-row');
        
        rows.forEach(row => {
            let show = true;
            
            if (departmentFilter && departmentFilter !== 'all') {
                const department = row.dataset.department;
                if (department !== departmentFilter) show = false;
            }
            
            if (statusFilter && statusFilter !== 'all') {
                const status = row.dataset.status;
                if (status !== statusFilter) show = false;
            }
            
            row.style.display = show ? '' : 'none';
        });
    }

    // Utility Methods
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} notification`;
        notification.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; float: right; cursor: pointer;">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    formatDate(date) {
        return new Intl.DateTimeFormat('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        }).format(new Date(date));
    }
}

// Initialize the application when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.app = new EmployeeManagementApp();
});

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = EmployeeManagementApp;
}
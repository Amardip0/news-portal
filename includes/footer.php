<?php
require_once __DIR__ . '/../config/helpers.php';
// Get current year for copyright
$current_year = date('Y');
?>
<!-- Footer -->
<footer class="mt-12 pt-8 border-t border-gray-200">
    <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center space-x-2 mb-4">
                    <i data-feather="globe" class="w-6 h-6 text-[#9CCB86]"></i>
                    <h3 class="text-xl font-bold"> News Hub</h3>
                </div>
                <p class="text-white/80 text-sm">Stay informed with the latest news from around the world. Quality journalism, trusted sources.</p>
            </div>
            <div>
                <h4 class="font-semibold mb-4">Quick Links</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="<?= e(app_url('index.php')) ?>" class="hover:text-[#9CCB86] transition-colors duration-200">Home</a></li>
                    <li><a href="<?= e(app_url('user/bookmarks.php')) ?>" class="hover:text-[#9CCB86] transition-colors duration-200">My Bookmarks</a></li>
                    <li><a href="<?= e(app_url('user/profile.php')) ?>" class="hover:text-[#9CCB86] transition-colors duration-200">My Profile</a></li>
                    <li><a href="<?= e(app_url('user/reading-history.php')) ?>" class="hover:text-[#9CCB86] transition-colors duration-200">Reading History</a></li>
                    <li><a href="<?= e(app_url('about.php')) ?>" class="hover:text-[#9CCB86] transition-colors duration-200">About Us</a></li>
                    
                </ul>
            </div>
            <div>
                <h4 class="font-semibold mb-4">Top Categories</h4>
                <ul class="space-y-2 text-sm">
                    <?php 
                    // Define categories if not already defined
                    $footer_categories = isset($categories) ? $categories : [
                        "World" => "globe",
                        "Business" => "dollar-sign", 
                        "Technology" => "cpu",
                        "Health" => "heart",
                        "Sports" => "award",
                        "Entertainment" => "film",
                        "Science" => "compass",
                        "Environment" => "sun"
                    ];
                    
                    // Display first 5 categories
                    $count = 0;
                    foreach($footer_categories as $cat_name => $icon): 
                        if($cat_name === "Home") continue;
                        if($count >= 5) break;
                    ?>
                        <li>
                            <a href="<?= e(app_url('index.php?cat=' . urlencode($cat_name))) ?>" class="hover:text-[#9CCB86] transition-colors duration-200 flex items-center gap-2">
                                <i data-feather="<?= $icon ?>" class="w-3 h-3"></i>
                                <?= htmlspecialchars($cat_name) ?>
                            </a>
                        </li>
                    <?php 
                        $count++;
                    endforeach; 
                    ?>
                </ul>
            </div>
            <div>
                <h4 class="font-semibold mb-4">Connect With Us</h4>
                <div class="flex space-x-4 mb-6">
                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-all duration-200 hover:scale-110">
                        <i data-feather="facebook" class="w-4 h-4"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-all duration-200 hover:scale-110">
                        <i data-feather="twitter" class="w-4 h-4"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-all duration-200 hover:scale-110">
                        <i data-feather="instagram" class="w-4 h-4"></i>
                    </a>
                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-all duration-200 hover:scale-110">
                        <i data-feather="youtube" class="w-4 h-4"></i>
                    </a>
                </div>
                <!--
                <div class="mb-4">
                    <h4 class="font-semibold mb-2">Newsletter</h4>
                    <div class="flex">
                        <input type="email" 
                               placeholder="Your email" 
                               class="bg-white/10 text-white placeholder-white/70 px-4 py-2 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-[#9CCB86] text-sm w-full">
                        <button class="bg-[#9CCB86] text-[#134E5E] px-4 py-2 rounded-r-lg font-medium hover:bg-[#8BBB76] transition-colors duration-200">
                            <i data-feather="send" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                
                <p class="text-sm text-white/70">
                    <i data-feather="mail" class="w-3 h-3 inline mr-1"></i>
                    <a href="mailto:support@newshub.com" class="hover:text-[#9CCB86] transition-colors duration-200">support@newshub.com</a>
                </p>-->
                <p class="text-xs mt-6 text-white/60">© <?= $current_year ?> News Hub. All rights reserved.</p>
            </div>
        </div>
        
        <!-- Bottom section -->
        <div class="mt-8 pt-6 border-t border-white/20">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="text-sm text-white/70 mb-4 md:mb-0">
                    <a href="<?= e(app_url('privacy.php')) ?>" class="hover:text-white transition-colors duration-200 mr-4">Privacy Policy</a>
                    <a href="<?= e(app_url('terms.php')) ?>" class="hover:text-white transition-colors duration-200 mr-4">Terms of Service</a>
                    <a href="<?= e(app_url('cookies.php')) ?>" class="hover:text-white transition-colors duration-200">Cookie Policy</a>
                </div>
                <div class="text-sm text-white/70">
                    <span>Made with <i data-feather="heart" class="w-3 h-3 inline text-red-300 fill-red-300"></i> for news lovers</span>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- JavaScript for footer functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Newsletter subscription
    const newsletterForm = document.querySelector('footer input[type="email"] + button');
    if (newsletterForm) {
        newsletterForm.addEventListener('click', function(e) {
            e.preventDefault();
            const emailInput = this.previousElementSibling;
            const email = emailInput.value.trim();
            
            if (!email) {
                showFooterMessage('Please enter your email address', 'warning');
                return;
            }
            
            if (!validateEmail(email)) {
                showFooterMessage('Please enter a valid email address', 'warning');
                return;
            }
            
            // Simulate subscription
            showFooterMessage('Thank you for subscribing to our newsletter!', 'success');
            emailInput.value = '';
            
            // You can add AJAX call here for real subscription
            /*
            fetch('subscribe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                showFooterMessage(data.message, data.status);
                if (data.status === 'success') {
                    emailInput.value = '';
                }
            });
            */
        });
    }
    
    // Social media hover effects
    const socialLinks = document.querySelectorAll('footer .flex.space-x-4 a');
    socialLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            const icon = this.querySelector('svg, i');
            if (!icon) return;
            const iconName = icon.getAttribute('data-feather') || '';
            if (iconName === 'facebook' || this.innerHTML.includes('facebook')) {
                icon.classList.add('text-blue-300');
            } else if (iconName === 'twitter' || this.innerHTML.includes('twitter')) {
                icon.classList.add('text-blue-400');
            } else if (iconName === 'instagram' || this.innerHTML.includes('instagram')) {
                icon.classList.add('text-pink-300');
            } else if (iconName === 'youtube' || this.innerHTML.includes('youtube')) {
                icon.classList.add('text-red-400');
            }
        });

        link.addEventListener('mouseleave', function() {
            const icon = this.querySelector('svg, i');
            if (!icon) return;
            icon.classList.remove('text-blue-300', 'text-blue-400', 'text-pink-300', 'text-red-400');
            icon.style.color = '';
        });
    });

    // Email validation function
    function validateEmail(email) {
        const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    }

    // Footer specific message function
    function showFooterMessage(message, type = 'success') {
        const messageDiv = document.createElement('div');
        messageDiv.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white font-medium flex items-center gap-2 z-50 transition-all duration-300 transform translate-x-full`;

        const colors = {
            'success': '#134E5E',
            'warning': '#f59e0b',
            'error': '#dc2626',
            'info': '#3b82f6'
        };

        messageDiv.style.backgroundColor = colors[type] || colors.success;

        let icon = 'check-circle';
        if (type === 'error') icon = 'alert-circle';
        if (type === 'warning') icon = 'alert-triangle';
        if (type === 'info') icon = 'info';

        const iconEl = document.createElement('i');
        iconEl.setAttribute('data-feather', icon);
        iconEl.className = 'w-5 h-5';
        const textSpan = document.createElement('span');
        textSpan.textContent = message;

        messageDiv.appendChild(iconEl);
        messageDiv.appendChild(textSpan);

        document.body.appendChild(messageDiv);
        if (typeof feather !== 'undefined') {
            feather.replace();
        }

        setTimeout(() => {
            messageDiv.style.transform = 'translateX(0)';
        }, 10);

        setTimeout(() => {
            messageDiv.style.transform = 'translateX(100%)';
            setTimeout(() => {
                messageDiv.remove();
            }, 300);
        }, 3000);
    }

    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    // Animate footer on scroll into view (with fallback so footer never stays hidden)
    const footerElement = document.querySelector('footer');
    if (footerElement) {
        if ('IntersectionObserver' in window) {
            const footerObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-fadeIn');
                    }
                });
            }, { threshold: 0.05 });
            footerObserver.observe(footerElement);
        }
        setTimeout(() => footerElement.classList.add('animate-fadeIn'), 300);
    }
});
</script>

<!-- Additional CSS for footer -->
<style>
/* Footer specific animations */
footer {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.6s ease, transform 0.6s ease;
}

footer.animate-fadeIn {
    opacity: 1;
    transform: translateY(0);
}

/* Newsletter input focus */
footer input:focus {
    box-shadow: 0 0 0 3px rgba(156, 203, 134, 0.3);
}

/* Social media icons animation */
footer .flex.space-x-4 a {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Footer link hover effects */
footer a:hover {
    transform: translateY(-2px);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    footer .grid {
        gap: 2rem;
    }
    
    footer .flex.space-x-4 {
        justify-content: center;
    }
    
    footer .text-sm.mb-4.md\:mb-0 {
        text-align: center;
        margin-bottom: 1rem;
    }
    
    footer .text-sm.text-white\/70:last-child {
        text-align: center;
    }
}
</style>
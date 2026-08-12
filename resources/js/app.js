//
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (sidebar && overlay) {
        // Find the header to inject the hamburger button
        const header = document.querySelector('header');
        if (header) {
            const hamburgerBtn = document.createElement('button');
            hamburgerBtn.className = 'lg:hidden p-2 text-gray-500 hover:text-[#007cc3] focus:outline-none mr-4 transition-colors';
            hamburgerBtn.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>';
            
            // Insert at the beginning of the header
            header.insertBefore(hamburgerBtn, header.firstChild);

            // Toggle logic
            const toggleSidebar = () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            };

            hamburgerBtn.addEventListener('click', toggleSidebar);
            overlay.addEventListener('click', toggleSidebar);
        }
    }
});

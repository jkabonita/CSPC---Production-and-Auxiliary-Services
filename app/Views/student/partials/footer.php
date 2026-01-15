<!-- Footer -->
<footer class="bg-white border-t border-gray-200 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- About -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-store text-white text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">ProdAxSys</h3>
                        <p class="text-sm text-gray-500">CSPC Production & Auxiliary Services</p>
                    </div>
                </div>
                <p class="text-gray-600 mb-4">
                    Your trusted source for quality products from Camarines Sur Polytechnic Colleges. 
                    Experience seamless shopping with our innovative QR code-based ordering system.
                </p>
                <div class="flex space-x-4">
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-gray-500">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Quick Links</h4>
                <ul class="space-y-2">
                    <li><a href="<?= base_url('/') ?>" class="text-gray-600 hover:text-gray-900">Shop</a></li>
                    <li><a href="<?= base_url('orders') ?>" class="text-gray-600 hover:text-gray-900">My Orders</a></li>
                    <li><a href="<?= base_url('profile') ?>" class="text-gray-600 hover:text-gray-900">Profile</a></li>
                    <li><a href="#" class="text-gray-600 hover:text-gray-900">Help & Support</a></li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div>
                <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Contact</h4>
                <ul class="space-y-2 text-gray-600">
                    <li class="flex items-center">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        CSPC Campus, Nabua, Camarines Sur
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-phone mr-2"></i>
                        (054) 123-4567
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-envelope mr-2"></i>
                        prodaxsys@cspc.edu.ph
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-gray-200 mt-8 pt-8">
            <p class="text-center text-gray-500 text-sm">
                © <?= date('Y') ?> ProdAxSys - CSPC Production and Auxiliary Services. All rights reserved.
            </p>
        </div>
    </div>
</footer> 
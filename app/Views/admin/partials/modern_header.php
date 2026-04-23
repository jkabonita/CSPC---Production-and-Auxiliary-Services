<!-- ===== Header Start ===== -->
<header class="flex h-20 items-center gap-4 border-b border-gray-200 bg-white px-4 sm:px-10 dark:border-gray-800 dark:bg-black">
  <!-- Sidebar Toggle -->
  <button
    @click="sidebarToggle = !sidebarToggle"
    aria-controls="sidebar"
    :aria-expanded="sidebarToggle"
    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white"
    :class="sidebarToggle ? 'lg:hidden' : ''"
  >
    <span class="sr-only">Toggle sidebar</span>
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M3 7H21M3 12H21M3 17H21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    </svg>
  </button>

  <!-- Sidebar Open Button (Mobile) -->
  <button
    @click="sidebarToggle = !sidebarToggle"
    aria-controls="sidebar"
    :aria-expanded="sidebarToggle"
    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white lg:hidden"
    :class="sidebarToggle ? 'hidden' : ''"
  >
    <span class="sr-only">Open sidebar</span>
    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M3 7H21M3 12H21M3 17H21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    </svg>
  </button>

  <div class="flex flex-1 items-center justify-between">
    <!-- Search Bar -->
    <div class="hidden lg:block">
      <form
        x-data="{searchValue: ''}"
        @submit.prevent="console.log('Search:', searchValue)"
        class="relative w-96"
      >
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
          <svg
            class="h-5 w-5 text-gray-400"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
          >
            <path
              fill-rule="evenodd"
              d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
              clip-rule="evenodd"
            />
          </svg>
        </div>
        <input
          x-model="searchValue"
          type="search"
          id="search"
          name="search"
          placeholder="Search..."
          class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-4 text-gray-900 placeholder-gray-400 transition-colors focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white dark:placeholder-gray-500 dark:focus:border-brand-400 dark:focus:ring-brand-400"
        />
      </form>
    </div>

    <!-- Mobile Search Button -->
    <button
      x-data
      @click="$dispatch('open-search-modal')"
      class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white lg:hidden"
    >
      <span class="sr-only">Search</span>
      <svg
        class="h-5 w-5"
        viewBox="0 0 20 20"
        fill="currentColor"
        aria-hidden="true"
      >
        <path
          fill-rule="evenodd"
          d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z"
          clip-rule="evenodd"
        />
      </svg>
    </button>

    <!-- Right Side -->
    <div class="flex items-center gap-2">
      <!-- Notifications -->
      <div x-data="{ open: false }" class="relative">
        <button
          @click="open = !open"
          class="relative flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white"
        >
          <span class="sr-only">View notifications</span>
          <svg
            class="h-5 w-5"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M12 2C13.1046 2 14 2.89543 14 4C14 4.26264 13.9736 4.51817 13.9258 4.76379L13.9258 4.76379C16.6644 5.75378 18.4359 8.38714 18.4978 11.3718C18.5 11.5266 18.5 11.6805 18.5 11.8333V14.1667C18.5 14.9367 18.7567 15.6851 19.2323 16.2954C19.4616 16.5702 19.5 16.9566 19.3284 17.2716C19.1568 17.5866 18.7875 17.75 18.4 17.75H5.6C5.21254 17.75 4.84322 17.5866 4.67162 17.2716C4.50002 16.9566 4.53844 16.5702 4.76767 16.2954C5.24328 15.6851 5.5 14.9367 5.5 14.1667V11.8333C5.5 11.6805 5.50003 11.5266 5.50224 11.3718C5.5641 8.38714 7.33564 5.75378 10.0742 4.76379C10.0264 4.51817 10 4.26264 10 4C10 2.89543 10.8954 2 12 2Z"
              fill="currentColor"
            />
            <path
              d="M10.5 20.25C10.5 19.4216 11.1716 18.75 12 18.75C12.8284 18.75 13.5 19.4216 13.5 20.25C13.5 21.0784 12.8284 21.75 12 21.75C11.1716 21.75 10.5 21.0784 10.5 20.25Z"
              fill="currentColor"
            />
          </svg>
          <!-- Notification Badge -->
          <span class="absolute -top-1 -right-1 inline-flex items-center justify-center w-4 h-4 text-xs font-bold text-white bg-red-500 rounded-full">
            3
          </span>
        </button>

        <!-- Notifications Dropdown -->
        <div
          x-show="open"
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0 scale-95"
          x-transition:enter-end="opacity-100 scale-100"
          x-transition:leave="transition ease-in duration-75"
          x-transition:leave-start="opacity-100 scale-100"
          x-transition:leave-end="opacity-0 scale-95"
          @click.outside="open = false"
          class="absolute right-0 z-50 mt-2 w-80 origin-top-right rounded-xl bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none dark:bg-gray-900 dark:ring-gray-700"
          style="display: none;"
        >
          <div class="p-4">
            <div class="flex items-center justify-between mb-3">
              <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                Notifications
              </h3>
              <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full dark:bg-blue-900 dark:text-blue-300">
                3 New
              </span>
            </div>
            <div class="space-y-3">
              <!-- Notification Item -->
              <div class="flex items-start space-x-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                <div class="flex-shrink-0">
                  <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center dark:bg-green-900">
                    <svg class="w-4 h-4 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                  </div>
                </div>
                <div class="flex-1">
                  <p class="text-sm font-medium text-gray-900 dark:text-white">
                    New order received
                  </p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    Order #12345 from John Doe
                  </p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    2 minutes ago
                  </p>
                </div>
              </div>

              <!-- Notification Item -->
              <div class="flex items-start space-x-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                <div class="flex-shrink-0">
                  <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center dark:bg-yellow-900">
                    <svg class="w-4 h-4 text-yellow-600 dark:text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                  </div>
                </div>
                <div class="flex-1">
                  <p class="text-sm font-medium text-gray-900 dark:text-white">
                    Low stock alert
                  </p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    Product "Coffee Mug" is running low
                  </p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    1 hour ago
                  </p>
                </div>
              </div>

              <!-- Notification Item -->
              <div class="flex items-start space-x-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                <div class="flex-shrink-0">
                  <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center dark:bg-blue-900">
                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                      <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"></path>
                      <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"></path>
                    </svg>
                  </div>
                </div>
                <div class="flex-1">
                  <p class="text-sm font-medium text-gray-900 dark:text-white">
                    New message
                  </p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    You have a new message from support
                  </p>
                  <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    3 hours ago
                  </p>
                </div>
              </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
              <a
                href="#"
                class="text-sm font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400 dark:hover:text-brand-300"
              >
                View all notifications
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Dark Mode Toggle -->
      <button
        x-data="{ darkMode: false }"
        @click="darkMode = !darkMode; $dispatch('toggle-dark-mode')"
        class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white"
      >
        <span class="sr-only">Toggle dark mode</span>
        <svg
          x-show="!darkMode"
          class="h-5 w-5"
          fill="none"
          viewBox="0 0 24 24"
          stroke="currentColor"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
          />
        </svg>
        <svg
          x-show="darkMode"
          class="h-5 w-5"
          fill="none"
          viewBox="0 0 24 24"
          stroke="currentColor"
          style="display: none;"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"
          />
        </svg>
      </button>

      <!-- User Menu -->
      <div x-data="{ open: false }" class="relative">
        <button
          @click="open = !open"
          class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
        >
          <div class="h-8 w-8 rounded-full bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center">
            <span class="text-sm font-medium text-white">A</span>
          </div>
          <div class="hidden sm:block text-left">
            <p class="text-sm font-medium text-gray-900 dark:text-white">
              Admin User
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
              admin@prodaxsys.com
            </p>
          </div>
          <svg
            class="h-4 w-4 text-gray-400"
            viewBox="0 0 20 20"
            fill="currentColor"
          >
            <path
              fill-rule="evenodd"
              d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
              clip-rule="evenodd"
            />
          </svg>
        </button>

        <!-- User Menu Dropdown -->
        <div
          x-show="open"
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0 scale-95"
          x-transition:enter-end="opacity-100 scale-100"
          x-transition:leave="transition ease-in duration-75"
          x-transition:leave-start="opacity-100 scale-100"
          x-transition:leave-end="opacity-0 scale-95"
          @click.outside="open = false"
          class="absolute right-0 z-50 mt-2 w-56 origin-top-right rounded-xl bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none dark:bg-gray-900 dark:ring-gray-700"
          style="display: none;"
        >
          <div class="p-2">
            <!-- User Info -->
            <div class="px-3 py-2 border-b border-gray-200 dark:border-gray-700">
              <p class="text-sm font-medium text-gray-900 dark:text-white">
                Admin User
              </p>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                admin@prodaxsys.com
              </p>
            </div>

            <!-- Menu Items -->
            <div class="py-2">
              <a
                href="<?= base_url('admin/profile') ?>"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                Profile
              </a>
              
              <a
                href="<?= base_url('admin/settings') ?>"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                Settings
              </a>

              <a
                href="<?= base_url('admin/help') ?>"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Help & Support
              </a>
            </div>

            <!-- Logout -->
            <div class="border-t border-gray-200 pt-2 dark:border-gray-700">
              <a
                href="<?= base_url('admin/logout') ?>"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20"
              >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                Sign Out
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>
<!-- ===== Header End ===== -->
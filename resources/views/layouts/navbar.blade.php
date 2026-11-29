 <nav class="main-header" aria-label="Global">
     <div class="main-header-container !px-[0.85rem]">

         <div class="header-content-left">
             <!-- Start::header-element -->
             <div class="header-element">
                 <div class="horizontal-logo">
                     <a href="{{ route('dashboard') }}" class="header-logo flex items-center gap-2 font-bold text-primary text-base">
                         <i class="ri-car-line text-xl"></i>
                         <span>DriveFlow VRMS</span>
                     </a>
                 </div>
             </div>
             <!-- End::header-element -->

             <div class="header-element !items-center gap-3">
                 <!-- Start::header-link -->
                 <a aria-label="Hide Sidebar"
                     class="inline-flex items-center sidemenu-toggle animated-arrow header-link hor-toggle horizontal-navtoggle"
                     href="javascript:void(0);"><i class="header-icon fe fe-align-left"></i></a>
                 <!-- End::header-link -->

                 <span class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium text-textmuted">
                     <span class="badge bg-primary/10 text-primary uppercase">{{ auth()->user()?->role ?? 'user' }}</span>
                     <span>DriveFlow Vehicle Rental Management System</span>
                 </span>
             </div>
         </div>

         <div class="header-content-right">
             <!-- light and dark theme -->
             <div class="header-element header-theme-mode hidden !items-center sm:block !py-[1rem] !px-[0.65rem]">
                 <a aria-label="Switch to Dark Mode"
                     class="flex items-center justify-center flex-shrink-0 gap-2 text-xs font-medium transition-all rounded-full hs-dark-mode-active:hidden hs-dark-mode group dark:bg-bodybg dark:hover:bg-black/20 dark:text-white/70 dark:hover:text-white"
                     href="javascript:;" data-hs-theme-click-value="dark">
                     <svg xmlns="http://www.w3.org/2000/svg" class="header-link-icon" height="24"
                         viewBox="0 -960 960 960" width="24">
                         <path
                             d="M480-120q-150 0-255-105T120-480q0-150 105-255t255-105q14 0 27.5 1t26.5 3q-41 29-65.5 75.5T444-660q0 90 63 153t153 63q55 0 101-24.5t75-65.5q2 13 3 26.5t1 27.5q0 150-105 255T480-120Zm0-80q88 0 158-48.5T740-375q-20 5-40 8t-40 3q-123 0-209.5-86.5T364-660q0-20 3-40t8-40q-78 32-126.5 102T200-480q0 116 82 198t198 82Zm-10-270Z" />
                     </svg>
                 </a>
                 <a aria-label="Switch to Light Mode"
                     class="items-center justify-center flex-shrink-0 hidden gap-2 text-xs font-medium transition-all rounded-full hs-dark-mode-active:flex hs-dark-mode group text-defaulttextcolor dark:bg-bodybg dark:hover:bg-black/20 dark:text-white/70 dark:hover:text-white"
                     href="javascript:;" data-hs-theme-click-value="light">
                     <svg xmlns="http://www.w3.org/2000/svg" class="header-link-icon" fill="currentColor"
                         height="24" viewBox="0 -960 960 960" width="24">
                         <path
                             d="M480-360q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35Zm0 80q-83 0-141.5-58.5T280-480q0-83 58.5-141.5T480-680q83 0 141.5 58.5T680-480q0 83-58.5 141.5T480-280ZM200-440H40v-80h160v80Zm720 0H760v-80h160v80ZM440-760v-160h80v160h-80Zm0 720v-160h80v160h-80ZM256-650l-101-97 57-59 96 100-52 56Zm492 496-97-101 53-55 101 97-57 59Zm-98-550 97-101 59 57-100 96-56-52ZM154-212l101-97 55 53-97 101-59-57Zm326-268Z" />
                     </svg>
                 </a>
             </div>
             <!-- End light and dark theme -->

             <!-- Fullscreen -->
             <div class="header-element header-fullscreen py-[1rem] md:px-[0.65rem] px-2">
                 <a aria-label="Toggle Fullscreen" onclick="openFullscreen();" href="javascript:void(0);"
                     class="inline-flex flex-shrink-0 justify-center items-center gap-2 !rounded-full font-medium dark:hover:bg-black/20 dark:text-textmuted dark:hover:text-white">
                     <i class="bx bx-fullscreen full-screen-open header-link-icon"></i>
                     <i class="hidden bx bx-exit-fullscreen full-screen-close header-link-icon"></i>
                 </a>
             </div>
             <!-- End Fullscreen -->

             <!-- Header Profile -->
             @php
                 $currentUser = Auth::user();
                 $initials = collect(explode(' ', trim($currentUser->name ?? 'U')))
                     ->filter()
                     ->take(2)
                     ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                     ->implode('');
             @endphp
             <div class="header-element md:!px-[0.5rem] px-2 hs-dropdown profile-dropdown !items-center ti-dropdown [--placement:bottom-left]">
                 <button id="dropdown-profile" type="button"
                     class="hs-dropdown-toggle ti-dropdown-toggle !gap-2 !p-0 flex-shrink-0 me-0 !rounded-full !shadow-none text-xs align-middle !border-0 !shadow-transparent flex items-center">
                     @if (!empty($currentUser?->photo))
                         <img class="inline-block rounded-full object-cover w-[36px] h-[36px]"
                             src="{{ asset('storage/' . $currentUser->photo) }}"
                             alt="{{ $currentUser->name }}">
                     @else
                         <span class="inline-flex items-center justify-center rounded-full bg-primary text-white font-semibold w-[36px] h-[36px] text-xs">
                             {{ $initials }}
                         </span>
                     @endif
                 </button>
                 <div class="main-header-dropdown !-mt-2 !p-0 hs-dropdown-menu ti-dropdown-menu bg-white !border-0 border-defaultborder hidden !m-0"
                     aria-labelledby="dropdown-profile">
                     <ul class="pt-0 dropdown-menu header-profile-dropdown dropdown-menu-end main-profile-menu"
                         aria-labelledby="mainHeaderProfile">
                         <li>
                             <div class="text-white main-header-profile bg-primary menu-header-content">
                                 <div class="my-auto">
                                     <h6 class="mb-0 leading-none text-white">{{ $currentUser?->name }}</h6>
                                     <span class="text-[.6875rem] opacity-[0.8] leading-none">{{ $currentUser?->email }}</span>
                                 </div>
                             </div>
                         </li>
                         <li>
                             <a class="flex dropdown-item text-defaulttextcolor" href="{{ route('profile.myProfile') }}">
                                 <i class="bx bx-user-circle text-[1.125rem] me-2 opacity-[0.7]"></i>My Profile
                             </a>
                         </li>
                         <li>
                             <a class="flex dropdown-item text-defaulttextcolor border-block-end" href="{{ route('profile.edit') }}">
                                 <i class="bx bx-cog text-[1.125rem] me-2 opacity-[0.7]"></i>Account Settings
                             </a>
                         </li>
                         <li>
                             <form method="POST" action="{{ route('logout') }}">
                                 @csrf
                                 <a class="dropdown-item text-defaulttextcolor !rounded-bl-md !rounded-br-md flex"
                                     href="{{ route('logout') }}"
                                     onclick="event.preventDefault(); this.closest('form').submit();">
                                     <i class="bx bx-log-out text-[1.125rem] me-2 opacity-[0.7]"></i>Sign Out
                                 </a>
                             </form>
                         </li>
                     </ul>
                 </div>
             </div>
             <!-- End Header Profile -->

             <!-- Switcher Icon -->
             <div class="header-element px-[0.48rem]">
                 <button aria-label="Theme Switcher" type="button"
                     class="inline-flex items-center justify-center flex-shrink-0 gap-2 text-xs font-medium align-middle transition-all rounded-full hs-dropdown-toggle switcher-icon dark:text-white/70 dark:hover:text-white"
                     data-hs-overlay="#hs-overlay-switcher">
                     <svg xmlns="http://www.w3.org/2000/svg" class="header-link-icon animate-spin-slow"
                         width="24" height="24" viewBox="0 0 24 24">
                         <path
                             d="M12 16c2.206 0 4-1.794 4-4s-1.794-4-4-4-4 1.794-4 4 1.794 4 4 4zm0-6c1.084 0 2 .916 2 2s-.916 2-2 2-2-.916-2-2 .916-2 2-2z">
                         </path>
                         <path
                             d="m2.845 16.136 1 1.73c.531.917 1.809 1.261 2.73.73l.529-.306A8.1 8.1 0 0 0 9 19.402V20c0 1.103.897 2 2 2h2c1.103 0 2-.897 2-2v-.598a8.132 8.132 0 0 0 1.896-1.111l.529.306c.923.53 2.198.188 2.731-.731l.999-1.729a2.001 2.001 0 0 0-.731-2.732l-.505-.292a7.718 7.718 0 0 0 0-2.224l.505-.292a2.002 2.002 0 0 0 .731-2.732l-.999-1.729c-.531-.92-1.808-1.265-2.731-.732l-.529.306A8.1 8.1 0 0 0 15 4.598V4c0-1.103-.897-2-2-2h-2c-1.103 0-2 .897-2 2v.598a8.132 8.132 0 0 0-1.896 1.111l-.529-.306c-.924-.531-2.2-.187-2.731.732l-.999 1.729a2.001 2.001 0 0 0 .731 2.732l.505.292a7.683 7.683 0 0 0 0 2.223l-.505.292a2.003 2.003 0 0 0-.731 2.733zm3.326-2.758A5.703 5.703 0 0 1 6 12c0-.462.058-.926.17-1.378a.999.999 0 0 0-.47-1.108l-1.123-.65.998-1.729 1.145.662a.997.997 0 0 0 1.188-.142 6.071 6.071 0 0 1 2.384-1.399A1 1 0 0 0 11 5.3V4h2v1.3a1 1 0 0 0 .708.956 6.083 6.083 0 0 1 2.384 1.399.999.999 0 0 0 1.188.142l1.144-.661 1 1.729-1.124.649a1 1 0 0 0-.47 1.108c.112.452.17.916.17 1.378 0 .461-.058.925-.171 1.378a1 1 0 0 0 .471 1.108l1.123.649-.998 1.729-1.145-.661a.996.996 0 0 0-1.188.142 6.071 6.071 0 0 1-2.384 1.399A1 1 0 0 0 13 18.7l.002 1.3H11v-1.3a1 1 0 0 0-.708-.956 6.083 6.083 0 0 1-2.384-1.399.992.992 0 0 0-1.188-.141l-1.144.662-1-1.729 1.124-.651a1 1 0 0 0 .471-1.108z">
                         </path>
                     </svg>
                 </button>
             </div>
             <!-- Switcher Icon -->
         </div>
     </div>
 </nav>

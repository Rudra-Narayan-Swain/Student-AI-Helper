<style>
    .admin-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .pulse { display:inline-block; width:10px; height:10px; border-radius:50%; background-color:#10b981; box-shadow:0 0 0 0 rgba(16,185,129,0.7); animation:pulse 2s infinite; }
    @keyframes pulse { 0%{transform:scale(.95);box-shadow:0 0 0 0 rgba(16,185,129,.7)} 70%{transform:scale(1);box-shadow:0 0 0 10px rgba(16,185,129,0)} 100%{transform:scale(.95);box-shadow:0 0 0 0 rgba(16,185,129,0)} }
</style>
<nav class="admin-bg text-white shadow-lg">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center">
                <i class="fas fa-robot text-2xl mr-3"></i>
                <a href="dashboard.php" class="text-2xl font-bold">AI<span class="text-blue-200">Learn</span> Admin</a>
            </div>
            <div class="flex items-center space-x-6">
                <div class="flex items-center">
                    <span class="pulse mr-2"></span>
                    <span class="text-sm">Live</span>
                </div>
                <div class="flex items-center">
                    <i class="fas fa-user-circle text-xl mr-2"></i>
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</span>
                </div>
                <a href="../logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-full flex items-center transition duration-300 transform hover:scale-105">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

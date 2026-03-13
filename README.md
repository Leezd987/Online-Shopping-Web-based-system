Steps to setup in VSCode:
1. First Download github pull request and gitlens in extensions


Step 1: Clone project
1. Open VSCode
2. Press Ctrl+Shift+P to open Command Palette
3. Type: "Git: Clone" and select it
4. Paste the repository URL:
https://github.com/Leezd987/WEB-based.git
5. *Important* Choose save location: C:\xampp\htdocs\
6. *Important* When asked for folder name, use: online-shop
7. After clone completes, click "Open"

Step 2: Create database
1. Open browser: http://localhost/phpmyadmin (or from XAMPP control panel from practical)
2. Click "New" on left sidebar
3. Database name: online-shop (exactly!)
4. Choose "utf8_general_ci" from dropdown
5. Click "Create"
6. Import database

Step 3: Configure git user in VScode
1. Open terminal in vscode
2. Enter these commands
1. git config --global user.name "Your username"
2. git config --global user.email "your-github-email@example.com"
3. git config --global --get credential.helper

Step 4: Test if it works
1. Make sure XAMPP is running (Apache + MySQL)
2. In browser, go to: http://localhost/online-shop
3. You should see the website!

Daily Workflow***
When Starting Work (Get Latest Code)
1. Open project in VSCode
2. Go to Source Control view (⌥ icon, on left side bar 3rd icon)
3. Click "Pull" button (or source control ... menu → repositories →  online-shop ... menu → Pull)
This gets everyone's latest changes

When Making Changes
1. Edit files (they appear in Source Control under "Changes" with "M" for modified)
2. New files appear with "U" for untracked

To Commit Your Changes (after making changes)***
1. Go to Source Control view
2. There should be a blue Commit button, first write a commit message (what u changed) 
3. You will be prompted to stage files, click yes
4. Then click "Sync Changes" to push to github



# Development Clone Workflow - Quick Reference
# Created: August 26, 2025

## 🎯 **WORKFLOW COMMANDS**

### Start Development Session
```powershell
.\dev-workflow-simple.ps1 -Action start
```

### Deploy All Validated Changes (Clone → Main → XAMPP)
```powershell
.\dev-workflow-simple.ps1 -Action deploy
```

### Reset Clone to Match Main (Clean Start)
```powershell
.\dev-workflow-simple.ps1 -Action reset
```

### Manual File Deployment (for specific files)
```powershell
# Copy specific file from clone to main
Copy-Item "C:\Users\PC\Downloads\Quick Download Games\Self Plugins\VS Code Work\cw-stock-table-1.0.0.6-dev-clone\includes\class-cwst-free-gifts.php" "C:\Users\PC\Downloads\Quick Download Games\Self Plugins\VS Code Work\cw-stock-table-1.0.0.6\includes\class-cwst-free-gifts.php" -Force

# Then deploy to XAMPP for testing
Copy-Item "C:\Users\PC\Downloads\Quick Download Games\Self Plugins\VS Code Work\cw-stock-table-1.0.0.6\includes\class-cwst-free-gifts.php" "C:\xampp\htdocs\wordpress\wp-content\plugins\cw-stock-table\includes\class-cwst-free-gifts.php" -Force
```

## 📁 **DIRECTORY STRUCTURE**

```
📦 cw-stock-table-1.0.0.6/           # ✅ MAIN WORKSPACE (Production)
├── 📄 All production files...
└── 📜 dev-workflow.ps1

📦 cw-stock-table-1.0.0.6-dev-clone/ # 🧪 DEVELOPMENT CLONE (Experimental)
├── 📄 Experimental files...
└── 🚫 No workflow script (prevents confusion)

📦 C:\xampp\htdocs\...\cw-stock-table/ # 🌐 XAMPP (Testing)
└── 📄 Deployed files for live testing
```

## 🔄 **TYPICAL WORKFLOW**

1. **Start Session**: `.\dev-workflow.ps1 -Action start`
2. **Work in Clone**: Make experimental changes in `cw-stock-table-1.0.0.6-dev-clone`
3. **Test Changes**: Deploy individual files to XAMPP for testing
4. **Compare**: `.\dev-workflow.ps1 -Action compare` to see what changed
5. **Deploy Success**: `.\dev-workflow.ps1 -Action deploy -Description "Solution description"`
6. **Reset if Failed**: `.\dev-workflow.ps1 -Action reset` to start clean

## ✅ **BENEFITS**

- 🧹 **Clean Production**: Main workspace stays pristine
- 🧪 **Safe Experimentation**: Try multiple approaches risk-free
- 📊 **Easy Comparison**: See exactly what changed
- 🚀 **Validated Deployment**: Only working solutions reach production
- 💾 **Automatic Backup**: Every deployment creates backup points

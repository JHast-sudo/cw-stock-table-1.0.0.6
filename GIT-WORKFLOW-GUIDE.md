# CW Stock Table Plugin - Git Workflow Guide

## 🎯 **Perfect Branch Strategy**

### **Main Branches:**
- `main` → Production-ready, clean, stable code
- `develop` → Integration branch for features
- `feature/*` → Individual feature development
- `hotfix/*` → Critical bug fixes
- `release/*` → Release preparation

### **Workflow Commands:**

#### **1. Initial Setup (One Time)**
```bash
git init
git add .
git commit -m "Initial plugin state v1.0.0.21 - Clean baseline"
git branch develop
```

#### **2. Feature Development Workflow**
```bash
# Start new feature
git checkout develop
git pull origin develop  # If using remote
git checkout -b feature/ajax-pricing-fix

# Work on feature
# Make changes, test, commit frequently
git add .
git commit -m "Add WoodMart AJAX pricing fix"

# Deploy to XAMPP for testing
git checkout feature/ajax-pricing-fix
robocopy . "C:\xampp\htdocs\wordpress\wp-content\plugins\cw-stock-table" /E /XD .git backups

# If feature works perfectly
git checkout develop
git merge feature/ajax-pricing-fix
git branch -d feature/ajax-pricing-fix

# If ready for production
git checkout main
git merge develop
```

#### **3. Instant Rollback Power**
```bash
# Rollback to any previous state
git log --oneline  # See commit history
git checkout [commit-hash]  # Go to any point in time
git checkout main  # Back to latest stable

# Rollback specific files
git checkout HEAD~1 includes/class-cwst-free-gifts.php

# Nuclear rollback (danger!)
git reset --hard HEAD~3  # Go back 3 commits
```

#### **4. Emergency Hotfix**
```bash
# Critical bug on production
git checkout main
git checkout -b hotfix/critical-cart-bug
# Fix the bug
git add .
git commit -m "Fix critical cart calculation bug"
git checkout main
git merge hotfix/critical-cart-bug
git checkout develop
git merge hotfix/critical-cart-bug  # Keep develop updated
git branch -d hotfix/critical-cart-bug
```

#### **5. Safe Experimentation**
```bash
# Try risky changes without fear
git checkout -b experiment/new-modal-system
# Make experimental changes
# If it breaks everything:
git checkout develop  # Instant clean state!
git branch -D experiment/new-modal-system  # Delete failed experiment
```

## 🚀 **Deployment Strategy**

### **Local Testing (XAMPP)**
```bash
# Deploy current branch to XAMPP
git-deploy-to-xampp.cmd  # Custom script we'll create
```

### **Production Deployment**
```bash
# Only from main branch
git checkout main
git tag v1.0.0.22  # Version tagging
# Deploy to production server
```

## 📊 **Branch Protection Rules**
- Never commit directly to `main`
- All features must go through `develop` first
- Use descriptive commit messages
- Tag all releases
- Keep feature branches small and focused

## 🔍 **Useful Git Commands**
```bash
# See what changed
git diff
git diff --staged
git diff main..develop

# See commit history
git log --oneline --graph
git log --since="2 days ago"

# See current status
git status
git branch -a

# Stash work in progress
git stash
git stash pop

# Cherry-pick specific commits
git cherry-pick [commit-hash]
```

## 🎯 **Benefits of This Setup**
- ✅ Clean main branch always stable
- ✅ Instant rollback to any point
- ✅ Safe experimentation in branches
- ✅ All files in sync during rollbacks
- ✅ Professional version control
- ✅ No more manual backup folders
- ✅ Easy collaboration potential
- ✅ Release tagging and history

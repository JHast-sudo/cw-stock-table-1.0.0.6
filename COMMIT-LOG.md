# 📋 CW Stock Table Plugin - Commit Log

## 🚀 Quick Commands
```bash
git log --oneline           # See all commits
git log --oneline -10       # Last 10 commits
git checkout <commit-hash>  # Go to specific commit
git checkout master         # Back to production
```

## 📍 Current Commits (Auto-updated by running: git log --oneline)

### Feature Branch: fix-ajax-pricing
- **d2018a8** - Added AJAX fix hook registration ← **CURRENT**

### Master/Develop Branch
- **d1a7c39** - Initial commit: CW Stock Table Plugin v1.0.0.21 - Clean baseline

## 🔄 Workflow Commands
```bash
# Create restore point
git add . && git commit -m "Your message here"

# Go back to any point
git reset --hard <commit-hash>

# Deploy current version
./deploy.ps1

# Switch branches
git checkout master         # Production
git checkout develop        # Integration
git checkout feature/fix-ajax-pricing  # Current work
```

## 📊 Branch Status
```
master ── (d1a7c39) Clean v1.0.0.21
  │
develop ── (d1a7c39) Clean v1.0.0.21
  │
feature/fix-ajax-pricing ── (d2018a8) AJAX hook registration ← YOU ARE HERE
```

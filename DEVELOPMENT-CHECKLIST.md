# DEVELOPMENT VALIDATION CHECKLIST
## MANDATORY - Run BEFORE any code changes

### PRE-DEVELOPMENT VALIDATION

**1. RUN VALIDATION SCRIPT**
```powershell
.\dev-validation.ps1
```
- ❌ STOP if any FAIL status
- ⚠️ Review any WARN status  
- ✅ Only proceed if PASS

**2. MANUAL CHECKS**
- [ ] Read existing related code first
- [ ] Check method naming conventions
- [ ] Verify integration points
- [ ] Plan incremental approach

### DEVELOPMENT PROTOCOL

**3. SMALL INCREMENTAL CHANGES**
- [ ] Make ONE small change at a time
- [ ] Test immediately after each change
- [ ] Run validation script after edits
- [ ] Check error logs before continuing

**4. METHOD IMPLEMENTATION**
- [ ] Search for existing similar methods first
- [ ] Use consistent naming patterns
- [ ] Follow existing code style
- [ ] Add proper error handling

**5. INTEGRATION TESTING**
- [ ] Test in browser immediately
- [ ] Check WordPress/PHP error logs
- [ ] Verify no broken functionality
- [ ] Test edge cases

### POST-DEVELOPMENT VALIDATION

**6. FINAL VALIDATION**
```powershell
.\dev-validation.ps1 -Verbose
```
- [ ] No undefined method calls
- [ ] No syntax errors
- [ ] All integrations working
- [ ] Create backup snapshot

### QUALITY GATES

**❌ NEVER PROCEED IF:**
- Validation script shows FAIL
- Any undefined method calls detected
- Syntax errors in get_errors output
- Any existing functionality broken
- Integration points not working

### AUTOMATION COMMANDS

**Quick validation:**
```powershell
.\dev-validation.ps1
```

**Detailed analysis:**
```powershell
.\dev-validation.ps1 -Verbose
```

**Check specific file for errors:**
```bash
# Use VSCode get_errors tool
get_errors: ["path/to/file.php"]
```

**Search for method definitions:**
```bash
# Use VSCode grep_search tool
grep_search: "function method_name"
```

### EMERGENCY PROCEDURES

**If validation fails:**
1. STOP all development immediately
2. Identify the specific issue
3. Fix the root cause 
4. Re-run validation
5. Only proceed when PASS

**If method not found:**
1. Search entire codebase for existing method
2. Check naming variations (get_, set_, etc.)
3. Either use existing method or create new one
4. Update validation and test

### SESSION PROTOCOL

**Start of every session:**
1. Run `.\dev-validation.ps1`
2. Review previous changes
3. Test existing functionality
4. Plan incremental approach

**End of every session:**
1. Run `.\dev-validation.ps1`
2. Test in browser
3. Check error logs
4. Create backup if changes made

---

**REMEMBER:** 10 minutes of validation saves hours of debugging!

#!/usr/bin/env python3
import os
import sys
import shutil
import fnmatch

if len(sys.argv) < 2:
    print("Usage: python copy-dist.py <destination_dir>")
    sys.exit(1)

dest = sys.argv[1]
root_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(root_dir)

patterns = []
distignore_path = os.path.join(root_dir, '.distignore')
if os.path.exists(distignore_path):
    with open(distignore_path, 'r', encoding='utf-8') as f:
        for line in f:
            line = line.strip()
            if line and not line.startswith('#'):
                patterns.append(line)

# Ensure dev/build artifacts are always ignored
patterns += ['.git', '.git/*', 'build', 'build/*', '*.zip', 'scratch', 'scratch/*', 'svn-staging', 'svn-staging/*']

for root, dirs, files in os.walk('.'):
    rel_root = os.path.relpath(root, '.').replace('\\', '/')
    if rel_root == '.':
        rel_root = ''

    # Filter directories in-place to prevent traversing ignored dirs
    filtered_dirs = []
    for d in dirs:
        dir_rel = (rel_root + '/' + d).lstrip('/')
        ignored = False
        for p in patterns:
            pat = p.rstrip('/')
            if fnmatch.fnmatch(d, pat) or fnmatch.fnmatch(dir_rel, pat):
                ignored = True
                break
        if not ignored:
            filtered_dirs.append(d)
    dirs[:] = filtered_dirs

    for file in files:
        rel_file = (rel_root + '/' + file).lstrip('/')
        ignored = False
        for p in patterns:
            pat = p.rstrip('/')
            if fnmatch.fnmatch(file, pat) or fnmatch.fnmatch(rel_file, pat) or fnmatch.fnmatch(os.path.basename(rel_file), pat):
                ignored = True
                break
        if not ignored:
            dst_file = os.path.join(dest, rel_file)
            os.makedirs(os.path.dirname(dst_file), exist_ok=True)
            shutil.copy2(os.path.join(root, file), dst_file)

print(f"Copied distribution files to {dest}")

# Project delivery workflow

- After completing and verifying a project change, commit the relevant changes, merge them into `main`, and push both `main` and `codex/wasmer-deploy` to GitHub. Keep both branches synchronized while preserving existing changes on each branch. Then deploy to Wasmer and verify the live result. The user has authorized this workflow for all future changes in this project; no additional merge or deployment confirmation is needed.
- The active deployment branch is `codex/wasmer-deploy` in `C:/Users/aboni/.codex/worktrees/wasmer-deploy/PRODAXSYSFinal`. Preserve the Wasmer configuration on that branch.
- Deploy GitHub repository `jkabonita/CSPC---Production-and-Auxiliary-Services`, branch `codex/wasmer-deploy`, to Wasmer app `abonitajancee/prodaxsys` at `https://prodaxsys.wasmer.app`.
- Keep credentials, environment values, SQL exports, and unrelated changes out of commits.

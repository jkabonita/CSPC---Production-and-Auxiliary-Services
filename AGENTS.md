# Project delivery workflow

- After completing and verifying a project change, commit and push the relevant changes to GitHub, then deploy them to Wasmer and verify the live result. The user has authorized this workflow for future changes in this project.
- The active deployment branch is `codex/wasmer-deploy` in `C:/Users/aboni/.codex/worktrees/wasmer-deploy/PRODAXSYSFinal`. Preserve the Wasmer configuration on that branch.
- Deploy GitHub repository `jkabonita/CSPC---Production-and-Auxiliary-Services`, branch `codex/wasmer-deploy`, to Wasmer app `abonitajancee/prodaxsys` at `https://prodaxsys.wasmer.app`.
- Keep credentials, environment values, SQL exports, and unrelated changes out of commits.

import subprocess

message = input("Commit message: ").strip()

if not message:
    message = "Update"

subprocess.run(["git", "add", "."])

result = subprocess.run(["git", "commit", "-m", message])

if result.returncode == 0:
    subprocess.run(["git", "push"])
else:
    print("Commit failed, not pushing")





print("Done!")
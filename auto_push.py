import subprocess

message = input("Commit message: ")

subprocess.run(["git", "add", "."])

subprocess.run(["git", "commit", "-m", message])

subprocess.run(["git", "push"])


print("Done!")
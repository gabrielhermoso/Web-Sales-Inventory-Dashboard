import subprocess

message = input("Commit message: ")

if not(message):
    message = "Update"

subprocess.run(["git", "add", "."])

subprocess.run(["git", "commit", "-m", message])




subprocess.run(["git", "push"])


print("Done!")